<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/** One character read by OCR: `char`, `ocr_class`, `script`, `confidence`, `bbox`. */
final class PlateCharacter implements \JsonSerializable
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
