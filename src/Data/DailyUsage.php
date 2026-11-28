<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/** One day of usage: `date`, `requests`, `plates_detected`, `cost`. */
final class DailyUsage implements \JsonSerializable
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
