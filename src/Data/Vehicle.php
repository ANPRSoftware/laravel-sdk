<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * A vehicle description: body type, colour, view angle, brand and model.
 *
 * Used for `body` (the main vehicle) and for each entry of `cars` (`all_cars` option),
 * where it also carries `car_id`, `described` and `plate_ids`.
 */
final class Vehicle implements \JsonSerializable
{
    use HasData;

    public function __construct(
        private readonly array $data,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /** Body type: sedan, hatchback, wagon, coupe, convertible, suv, pickup, minivan. */
    public function bodyType(): ?string
    {
        return $this->data['label'] ?? null;
    }

    public function colorName(): ?string
    {
        return $this->data['color']['name'] ?? null;
    }

    public function brand(): ?string
    {
        return $this->data['make_model']['brand'] ?? $this->data['brand']['label'] ?? null;
    }

    public function model(): ?string
    {
        return $this->data['make_model']['model'] ?? null;
    }

    /** View angle: front, back, side, or one of the semi-side angles. */
    public function viewAngle(): ?string
    {
        return $this->data['position']['label'] ?? null;
    }

    /** False for a vehicle that was counted but is too small in the frame to describe. */
    public function isDescribed(): bool
    {
        return (bool) ($this->data['described'] ?? true);
    }

    public function boundingBox(): ?PlatePosition
    {
        return isset($this->data['car_bbox']) ? PlatePosition::fromArray($this->data['car_bbox']) : null;
    }
}
