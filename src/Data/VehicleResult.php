<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/** Vehicle-only response: `success`, `cost`, `credits`, `timestamp`, plus the typed `body`. */
final class VehicleResult implements \JsonSerializable
{
    use HasData;

    private array $data;

    public readonly Vehicle $body;

    public function __construct(array $data)
    {
        $this->body = Vehicle::fromArray($data['body'] ?? []);

        $this->data = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}
