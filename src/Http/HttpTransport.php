<?php

namespace Anpr\LaravelSdk\Http;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Anpr\LaravelSdk\Contracts\TransportInterface;
use Anpr\LaravelSdk\Exceptions\AuthenticationException;
use Anpr\LaravelSdk\Exceptions\InsufficientBalanceException;
use Anpr\LaravelSdk\Exceptions\InvalidImageException;
use Anpr\LaravelSdk\Exceptions\NotFoundException;
use Anpr\LaravelSdk\Exceptions\RateLimitException;
use Anpr\LaravelSdk\Exceptions\ServerException;

class HttpTransport implements TransportInterface
{
    private readonly ?\Closure $retryWhen;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly int    $timeout,
        private readonly int    $retryTimes,
        private readonly int    $retrySleepMs,
        ?\Closure $retryWhen = null,
    ) {
        $this->retryWhen = $retryWhen;
    }

    public function postMultipart(string $uri, mixed $image, array $params = [], array $query = []): array
    {
        $request = $this->attach($this->authenticatedRequest(), 'file', $image);

        $formData = [];

        if (! empty($params)) {
            $formData['params'] = json_encode($params);
        }

        $response = $request->post($this->url($uri, $query), $formData);

        return $this->handleResponse($response);
    }

    public function postFiles(string $uri, array $files, array $fields = []): array
    {
        $request = $this->authenticatedRequest();

        foreach ($files as $name => $file) {
            $request = $this->attach($request, $name, $file);
        }

        $response = $request->post($this->url($uri), $this->stringify($fields));

        if (! $response->successful()) {
            $this->throwFor($response);
        }

        $headers = [];

        foreach ($response->headers() as $name => $values) {
            $headers[strtolower($name)] = implode(', ', (array) $values);
        }

        return ['body' => $response->body(), 'headers' => $headers];
    }

    public function get(string $uri, array $query = []): array
    {
        $response = $this->authenticatedRequest()->get($this->url($uri, $query));

        return $this->handleResponse($response);
    }

    public function getPublic(string $uri): array
    {
        $response = Http::timeout($this->timeout)->get($this->url($uri));

        return $this->handleResponse($response);
    }

    private function authenticatedRequest(): PendingRequest
    {
        return Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout($this->timeout)
            ->retry(
                $this->retryTimes,
                $this->retrySleepMs,
                $this->retryWhen ?? fn (\Exception $e) => $e->getCode() >= 500,
                throw: false,
            );
    }

    private function handleResponse(Response $response): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }

        $this->throwFor($response);
    }

    private function throwFor(Response $response): never
    {
        $body   = $response->json();
        $detail = is_array($body) ? ($body['detail'] ?? $response->body()) : $response->body();

        if (! is_string($detail)) {
            $detail = json_encode($detail);
        }

        $context = is_array($body) ? $body : null;

        throw match ($response->status()) {
            400, 422 => new InvalidImageException($detail, $response->status(), null, $context),
            401, 403 => new AuthenticationException($detail, $response->status(), null, $context),
            402 => new InsufficientBalanceException(
                $detail,
                required:  $this->amount($body, $detail, 'required'),
                available: $this->amount($body, $detail, 'available', 'remaining'),
            ),
            404 => new NotFoundException($detail, 404, null, $context),
            429 => new RateLimitException(
                $detail,
                retryAfterSeconds: $response->header('Retry-After')
                    ? (int) $response->header('Retry-After')
                    : null,
            ),
            default => new ServerException($detail, $response->status(), null, $context),
        };
    }

    /** Read an amount from the error body, falling back to the "Required: 2, remaining: 0" message. */
    private function amount(mixed $body, string $detail, string ...$keys): float
    {
        foreach ($keys as $key) {
            if (is_array($body) && isset($body[$key]) && is_numeric($body[$key])) {
                return (float) $body[$key];
            }

            if (preg_match('/' . $key . ':\s*\$?([0-9]+(?:\.[0-9]+)?)/i', $detail, $m)) {
                return (float) $m[1];
            }
        }

        return 0.0;
    }

    private function url(string $uri, array $query = []): string
    {
        $url   = rtrim($this->baseUrl, '/') . '/' . ltrim($uri, '/');
        $query = $this->stringify($query);

        return $query === [] ? $url : $url . '?' . http_build_query($query);
    }

    /**
     * Drop nulls and render booleans as "true"/"false", the form the API expects.
     *
     * @return array<string, string>
     */
    private function stringify(array $values): array
    {
        $out = [];

        foreach ($values as $key => $value) {
            if ($value === null) {
                continue;
            }

            $out[$key] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        return $out;
    }

    private function attach(PendingRequest $request, string $name, mixed $image): PendingRequest
    {
        [$contents, $filename] = $this->resolveImage($image);

        return $request->attach($name, $contents, $filename);
    }

    /**
     * Resolve an image to its bytes, so a retried request can send it again.
     *
     * @return array{0: string, 1: string}  Contents and file name
     */
    private function resolveImage(mixed $image): array
    {
        if ($image instanceof \SplFileInfo) {
            $path = $image->getRealPath() ?: $image->getPathname();
            $name = method_exists($image, 'getClientOriginalName')
                ? $image->getClientOriginalName()
                : $image->getFilename();

            return [$this->readFile($path), $name ?: 'image.jpg'];
        }

        if (is_resource($image)) {
            $contents = stream_get_contents($image);

            if ($contents === false) {
                throw new InvalidImageException('Unable to read the image stream.');
            }

            return [$contents, 'image.jpg'];
        }

        if (is_string($image) && $image !== '') {
            // A path to a file, otherwise the raw image bytes.
            if (! str_contains($image, "\0") && strlen($image) <= 4096 && is_file($image)) {
                return [$this->readFile($image), basename($image)];
            }

            return [$image, 'image.jpg'];
        }

        throw new InvalidImageException('Image must be a file path, image contents, stream or SplFileInfo.');
    }

    private function readFile(string $path): string
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            throw new InvalidImageException("Unable to read image file: {$path}");
        }

        return $contents;
    }
}
