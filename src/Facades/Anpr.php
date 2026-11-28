<?php

namespace Anpr\LaravelSdk\Facades;

use Illuminate\Support\Facades\Facade;
use Anpr\LaravelSdk\Data\DetectionResult;
use Anpr\LaravelSdk\Data\FrameJob;
use Anpr\LaravelSdk\Data\HealthResult;
use Anpr\LaravelSdk\Data\PlateLogoResult;
use Anpr\LaravelSdk\Data\ReadResult;
use Anpr\LaravelSdk\Data\UsageResult;
use Anpr\LaravelSdk\Data\VehicleResult;
use Anpr\LaravelSdk\Enums\Country;
use Anpr\LaravelSdk\Testing\AnprFake;

/**
 * @method static DetectionResult  detect(mixed $image, array $params = [], array $options = [])
 * @method static DetectionResult  detectCountry(Country|string $country, mixed $image, array $params = [], array $options = [])
 * @method static ReadResult       read(mixed $image, array $params = [], array $options = [])
 * @method static VehicleResult    car(mixed $image, array $options = [])
 * @method static VehicleResult    body(mixed $image)
 * @method static FrameJob         submitFrame(mixed $image, array $params = [], array $options = [])
 * @method static FrameJob         frame(string $jobId)
 * @method static array            frameQueue()
 * @method static PlateLogoResult  plateLogo(mixed $image, mixed $logo, array $options = [])
 * @method static UsageResult      usage(int $days = 30)
 * @method static HealthResult     health()
 *
 * @see \Anpr\LaravelSdk\AnprClient
 */
class Anpr extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'anpr';
    }

    /**
     * Replace the bound client with a fake for testing.
     */
    public static function fake(array $responses = []): AnprFake
    {
        $fake = new AnprFake($responses);

        static::swap($fake);

        return $fake;
    }
}
