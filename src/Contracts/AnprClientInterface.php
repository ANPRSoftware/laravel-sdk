<?php

namespace Anpr\LaravelSdk\Contracts;

use Anpr\LaravelSdk\Data\DetectionResult;
use Anpr\LaravelSdk\Data\FrameJob;
use Anpr\LaravelSdk\Data\HealthResult;
use Anpr\LaravelSdk\Data\PlateLogoResult;
use Anpr\LaravelSdk\Data\ReadResult;
use Anpr\LaravelSdk\Data\UsageResult;
use Anpr\LaravelSdk\Data\VehicleResult;
use Anpr\LaravelSdk\Enums\Country;

interface AnprClientInterface
{
    /**
     * Full pipeline: vehicle analysis → plate detection → classification → OCR.
     *
     * The plate country is detected automatically. UK plates are read by detectCountry() only.
     *
     * @param  string|resource|\SplFileInfo  $image    File path, image contents, stream, or file object
     * @param  array<string, mixed>          $params   Custom metadata forwarded to webhooks
     * @param  array<string, mixed>          $options  camera_id, main_only, plate_only, all_cars,
     *                                                 plate_attributes, body, color, position, brand, car_model
     */
    public function detect(mixed $image, array $params = [], array $options = []): DetectionResult;

    /**
     * Same as detect(), with the plate country fixed. Faster, and required for UK plates.
     *
     * @param  Country|string                $country  e.g. Country::UnitedKingdom or "uk"
     * @param  string|resource|\SplFileInfo  $image
     * @param  array<string, mixed>          $params
     * @param  array<string, mixed>          $options  Same options as detect()
     */
    public function detectCountry(Country|string $country, mixed $image, array $params = [], array $options = []): DetectionResult;

    /**
     * Read a pre-cropped plate image: classification and OCR, no detection.
     *
     * @param  string|resource|\SplFileInfo  $image
     * @param  array<string, mixed>          $params
     * @param  array<string, mixed>          $options  plate_attributes
     */
    public function read(mixed $image, array $params = [], array $options = []): ReadResult;

    /**
     * Describe the vehicle only — body type, colour, view angle, brand and model. No plate reading.
     *
     * @param  string|resource|\SplFileInfo  $image
     * @param  array<string, mixed>          $options  body_type, color, position, brand, car_model
     */
    public function car(mixed $image, array $options = []): VehicleResult;

    /**
     * Classify the vehicle body type only.
     *
     * @param  string|resource|\SplFileInfo  $image
     */
    public function body(mixed $image): VehicleResult;

    /**
     * Queue an image for background detection and return immediately.
     *
     * @param  string|resource|\SplFileInfo  $image
     * @param  array<string, mixed>          $params
     * @param  array<string, mixed>          $options  detect() options, plus country, coalesce, wait
     */
    public function submitFrame(mixed $image, array $params = [], array $options = []): FrameJob;

    /** State of a submitted frame, and its result once processed. */
    public function frame(string $jobId): FrameJob;

    /**
     * Frame queue status.
     *
     * @return array<string, mixed>
     */
    public function frameQueue(): array;

    /**
     * Replace the vehicle's plate with a logo and return the edited JPEG.
     *
     * @param  string|resource|\SplFileInfo  $image    Vehicle photo
     * @param  string|resource|\SplFileInfo  $logo     Logo image (a transparent PNG works best)
     * @param  array<string, mixed>          $options  logo_scale, padding, padding_unit, plate_color,
     *                                                 border_color, border_width, fit, plate_expand, ...
     */
    public function plateLogo(mixed $image, mixed $logo, array $options = []): PlateLogoResult;

    /**
     * Get usage statistics and remaining credits.
     *
     * @param  int  $days  Number of days to include in usage history (default: 30, max: 90)
     */
    public function usage(int $days = 30): UsageResult;

    /** Health check — returns model readiness status. */
    public function health(): HealthResult;
}
