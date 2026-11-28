<?php

namespace Anpr\LaravelSdk\Testing;

use Anpr\LaravelSdk\Contracts\AnprClientInterface;
use Anpr\LaravelSdk\Data\DetectionResult;
use Anpr\LaravelSdk\Data\FrameJob;
use Anpr\LaravelSdk\Data\HealthResult;
use Anpr\LaravelSdk\Data\PlateLogoResult;
use Anpr\LaravelSdk\Data\ReadResult;
use Anpr\LaravelSdk\Data\UsageResult;
use Anpr\LaravelSdk\Data\VehicleResult;
use Anpr\LaravelSdk\Enums\Country;
use PHPUnit\Framework\Assert;

class AnprFake implements AnprClientInterface
{
    private array $responses = [];
    private array $recorded  = [];

    public function __construct(array $responses = [])
    {
        $this->responses = $responses;
    }

    // --- Faking responses ---

    /** Used by detect(), and by detectCountry() unless fakeCountryDetection() was called. */
    public function fakeDetection(DetectionResult $result): self
    {
        $this->responses['detect'] = $result;

        return $this;
    }

    public function fakeCountryDetection(DetectionResult $result): self
    {
        $this->responses['detectCountry'] = $result;

        return $this;
    }

    public function fakeRead(ReadResult $result): self
    {
        $this->responses['read'] = $result;

        return $this;
    }

    /** Used by car() and body(). */
    public function fakeCar(VehicleResult $result): self
    {
        $this->responses['car'] = $result;

        return $this;
    }

    /** Used by submitFrame() and frame(). */
    public function fakeFrame(FrameJob $job): self
    {
        $this->responses['frame'] = $job;

        return $this;
    }

    public function fakePlateLogo(PlateLogoResult $result): self
    {
        $this->responses['plateLogo'] = $result;

        return $this;
    }

    public function fakeUsage(UsageResult $result): self
    {
        $this->responses['usage'] = $result;

        return $this;
    }

    public function fakeHealth(HealthResult $result): self
    {
        $this->responses['health'] = $result;

        return $this;
    }

    // --- Interface methods ---

    public function detect(mixed $image, array $params = [], array $options = []): DetectionResult
    {
        $this->recorded[] = ['method' => 'detect', 'image' => $image, 'params' => $params, 'options' => $options];

        return $this->responses['detect']
            ?? DetectionResult::fromArray($this->fixture('detect-success'));
    }

    public function detectCountry(Country|string $country, mixed $image, array $params = [], array $options = []): DetectionResult
    {
        $country = $country instanceof Country ? $country->value : strtolower(trim($country));

        $this->recorded[] = [
            'method'  => 'detectCountry',
            'country' => $country,
            'image'   => $image,
            'params'  => $params,
            'options' => $options,
        ];

        return $this->responses['detectCountry']
            ?? $this->responses['detect']
            ?? DetectionResult::fromArray(
                $this->fixture(in_array($country, ['uk', 'gb'], true) ? 'detect-uk' : 'detect-success')
            );
    }

    public function read(mixed $image, array $params = [], array $options = []): ReadResult
    {
        $this->recorded[] = ['method' => 'read', 'image' => $image, 'params' => $params, 'options' => $options];

        return $this->responses['read']
            ?? ReadResult::fromArray($this->fixture('read-success'));
    }

    public function car(mixed $image, array $options = []): VehicleResult
    {
        $this->recorded[] = ['method' => 'car', 'image' => $image, 'options' => $options];

        return $this->responses['car']
            ?? VehicleResult::fromArray($this->fixture('car-success'));
    }

    public function body(mixed $image): VehicleResult
    {
        $this->recorded[] = ['method' => 'body', 'image' => $image];

        return $this->responses['car']
            ?? VehicleResult::fromArray($this->fixture('car-success'));
    }

    public function submitFrame(mixed $image, array $params = [], array $options = []): FrameJob
    {
        $this->recorded[] = ['method' => 'submitFrame', 'image' => $image, 'params' => $params, 'options' => $options];

        return $this->responses['frame']
            ?? FrameJob::fromArray(['success' => true, 'job_id' => 'fake-job', 'status' => 'queued']);
    }

    public function frame(string $jobId): FrameJob
    {
        $this->recorded[] = ['method' => 'frame', 'job_id' => $jobId];

        return $this->responses['frame']
            ?? FrameJob::fromArray([
                'job_id' => $jobId,
                'status' => 'done',
                'result' => $this->fixture('detect-success'),
            ]);
    }

    public function frameQueue(): array
    {
        $this->recorded[] = ['method' => 'frameQueue'];

        return $this->responses['frameQueue'] ?? ['queue_depth' => 0];
    }

    public function plateLogo(mixed $image, mixed $logo, array $options = []): PlateLogoResult
    {
        $this->recorded[] = ['method' => 'plateLogo', 'image' => $image, 'logo' => $logo, 'options' => $options];

        return $this->responses['plateLogo'] ?? new PlateLogoResult('');
    }

    public function usage(int $days = 30): UsageResult
    {
        $this->recorded[] = ['method' => 'usage', 'days' => $days];

        return $this->responses['usage']
            ?? UsageResult::fromArray($this->fixture('usage-free'));
    }

    public function health(): HealthResult
    {
        $this->recorded[] = ['method' => 'health'];

        return $this->responses['health'] ?? HealthResult::fromArray([
            'status'    => 'healthy',
            'models'    => ['detection' => true, 'classification' => true, 'ocr' => true],
            'storage'   => true,
            'timestamp' => date('Y-m-d\TH:i:s'),
        ]);
    }

    // --- Assertions ---

    public function assertDetectCalled(?int $times = null): self
    {
        return $this->assertCalled('detect', $times);
    }

    public function assertDetectCountryCalled(Country|string|null $country = null, ?int $times = null): self
    {
        if ($country === null) {
            return $this->assertCalled('detectCountry', $times);
        }

        $country = $country instanceof Country ? $country->value : strtolower(trim($country));
        $calls   = array_filter($this->calls('detectCountry'), fn ($r) => $r['country'] === $country);

        if ($times !== null) {
            Assert::assertCount($times, $calls, "Expected detectCountry({$country}) to be called {$times} times.");
        } else {
            Assert::assertNotEmpty($calls, "Expected detectCountry({$country}) to be called at least once.");
        }

        return $this;
    }

    public function assertUsageCalled(?int $times = null): self
    {
        return $this->assertCalled('usage', $times);
    }

    /** Assert any client method was called, e.g. assertCalled('read') or assertCalled('car', 2). */
    public function assertCalled(string $method, ?int $times = null): self
    {
        $calls = $this->calls($method);

        if ($times !== null) {
            Assert::assertCount($times, $calls, "Expected {$method}() to be called {$times} times.");
        } else {
            Assert::assertNotEmpty($calls, "Expected {$method}() to be called at least once.");
        }

        return $this;
    }

    public function assertNothingCalled(): self
    {
        Assert::assertEmpty($this->recorded, 'Expected no API calls to be made.');

        return $this;
    }

    public function assertDetectCalledWithParams(array $expectedParams): self
    {
        return $this->assertCalledWith('detect', 'params', $expectedParams);
    }

    public function assertDetectCalledWithOptions(array $expectedOptions): self
    {
        return $this->assertCalledWith('detect', 'options', $expectedOptions);
    }

    /**
     * Recorded calls, optionally for one method.
     *
     * @return array<int, array<string, mixed>>
     */
    public function calls(?string $method = null): array
    {
        if ($method === null) {
            return $this->recorded;
        }

        return array_values(array_filter($this->recorded, fn ($r) => $r['method'] === $method));
    }

    private function assertCalledWith(string $method, string $key, array $expected): self
    {
        $found = false;

        foreach ($this->calls($method) as $call) {
            if (($call[$key] ?? []) === $expected) {
                $found = true;
                break;
            }
        }

        Assert::assertTrue($found, "Expected {$method}() to be called with specific {$key}.");

        return $this;
    }

    private function fixture(string $name): array
    {
        return json_decode(file_get_contents(__DIR__ . "/Fixtures/{$name}.json"), true);
    }
}
