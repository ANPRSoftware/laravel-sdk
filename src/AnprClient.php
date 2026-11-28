<?php

namespace Anpr\LaravelSdk;

use Anpr\LaravelSdk\Contracts\AnprClientInterface;
use Anpr\LaravelSdk\Contracts\TransportInterface;
use Anpr\LaravelSdk\Data\DetectionResult;
use Anpr\LaravelSdk\Data\FrameJob;
use Anpr\LaravelSdk\Data\HealthResult;
use Anpr\LaravelSdk\Data\PlateLogoResult;
use Anpr\LaravelSdk\Data\ReadResult;
use Anpr\LaravelSdk\Data\UsageResult;
use Anpr\LaravelSdk\Data\VehicleResult;
use Anpr\LaravelSdk\Enums\Country;

class AnprClient implements AnprClientInterface
{
    public function __construct(
        private readonly TransportInterface $transport,
        private readonly string $apiVersion = 'v1',
    ) {}

    public function detect(mixed $image, array $params = [], array $options = []): DetectionResult
    {
        $data = $this->transport->postMultipart($this->path('detect'), $image, $params, $options);

        return DetectionResult::fromArray($data);
    }

    public function detectCountry(Country|string $country, mixed $image, array $params = [], array $options = []): DetectionResult
    {
        $country = $country instanceof Country ? $country->value : strtolower(trim($country));

        $data = $this->transport->postMultipart(
            $this->path('detect/' . rawurlencode($country)),
            $image,
            $params,
            $options,
        );

        return DetectionResult::fromArray($data);
    }

    public function read(mixed $image, array $params = [], array $options = []): ReadResult
    {
        $data = $this->transport->postMultipart($this->path('read'), $image, $params, $options);

        return ReadResult::fromArray($data);
    }

    public function car(mixed $image, array $options = []): VehicleResult
    {
        $data = $this->transport->postMultipart($this->path('car'), $image, [], $options);

        return VehicleResult::fromArray($data);
    }

    public function body(mixed $image): VehicleResult
    {
        $data = $this->transport->postMultipart($this->path('body'), $image);

        return VehicleResult::fromArray($data);
    }

    public function submitFrame(mixed $image, array $params = [], array $options = []): FrameJob
    {
        if (($options['country'] ?? null) instanceof Country) {
            $options['country'] = $options['country']->value;
        }

        $data = $this->transport->postMultipart($this->path('frames'), $image, $params, $options);

        return FrameJob::fromArray($data);
    }

    public function frame(string $jobId): FrameJob
    {
        $data = $this->transport->get($this->path('frames/' . rawurlencode($jobId)));

        return FrameJob::fromArray($data);
    }

    public function frameQueue(): array
    {
        return $this->transport->get($this->path('frames'));
    }

    public function plateLogo(mixed $image, mixed $logo, array $options = []): PlateLogoResult
    {
        $response = $this->transport->postFiles(
            $this->path('plate-logo'),
            ['file' => $image, 'logo' => $logo],
            $options,
        );

        return new PlateLogoResult($response['body'], $response['headers']);
    }

    public function usage(int $days = 30): UsageResult
    {
        $data = $this->transport->get($this->path('usage'), ['days' => $days]);

        return UsageResult::fromArray($data);
    }

    public function health(): HealthResult
    {
        $data = $this->transport->getPublic('/health');

        return HealthResult::fromArray($data);
    }

    private function path(string $endpoint): string
    {
        return "/{$this->apiVersion}/{$endpoint}";
    }
}
