<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

final class PlatePosition implements \JsonSerializable
{
    use HasData;

    public function __construct(
        private readonly array $data,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function width(): int
    {
        return ($this->data['x2'] ?? 0) - ($this->data['x1'] ?? 0);
    }

    public function height(): int
    {
        return ($this->data['y2'] ?? 0) - ($this->data['y1'] ?? 0);
    }
}
