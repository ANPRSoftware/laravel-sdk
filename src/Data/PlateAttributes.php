<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * Plate classification: `country`, `emirate`, `color`, `type`, `size`, `text_color`.
 *
 * Any value can be "unknown". For UK plates `type` is the registration format.
 */
final class PlateAttributes implements \JsonSerializable
{
    use HasData;

    public function __construct(
        private readonly array $data,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}
