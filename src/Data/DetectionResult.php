<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * Detection response: `success`, `plates_found`, `unlicensed`, `cost`, `credits`, `timestamp`,
 * plus the typed `plates`, `body` and `cars` objects.
 */
final class DetectionResult implements \JsonSerializable
{
    use HasData;

    private array $data;

    /** @var PlateData[] */
    public readonly array $plates;

    /** The main vehicle. Null when vehicle analysis was skipped (`plate_only`). */
    public readonly ?Vehicle $body;

    /** @var Vehicle[] Every vehicle in the image. Filled with the `all_cars` option only. */
    public readonly array $cars;

    public function __construct(array $data)
    {
        $this->plates = array_map(
            fn (array $p) => PlateData::fromArray($p),
            $data['plates'] ?? []
        );

        $this->body = isset($data['body']) ? Vehicle::fromArray($data['body']) : null;

        $this->cars = array_map(
            fn (array $c) => Vehicle::fromArray($c),
            $data['cars'] ?? []
        );

        $this->data = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function hasPlates(): bool
    {
        return ($this->data['plates_found'] ?? 0) > 0;
    }

    public function firstPlate(): ?PlateData
    {
        return $this->plates[0] ?? null;
    }

    /** @return string[] */
    public function plateTexts(): array
    {
        return array_map(fn (PlateData $p) => $p->text->fullEn(), $this->plates);
    }

    /**
     * Plates that were detected but belong to a country your account is not
     * licensed to read. They carry country and position only, never text.
     */
    public function hasUnlicensedPlates(): bool
    {
        return ! empty($this->data['unlicensed']);
    }
}
