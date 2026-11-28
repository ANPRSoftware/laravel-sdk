<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/** Size of the plate in the source image: `plate_width_px`, `plate_height_px`, `band`, `note`. */
final class PlateQuality implements \JsonSerializable
{
    use HasData;

    public function __construct(
        private readonly array $data,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /** True when the plate was large enough in the image for a dependable read. */
    public function isOptimal(): bool
    {
        return ($this->data['band'] ?? null) === 'optimal';
    }
}
