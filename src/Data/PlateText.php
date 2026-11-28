<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * Plate text: `plate_code_en`, `plate_code_ar`, `plate_number_en`, `plate_number_ar`,
 * `confidence` (mean of the per-character scores) and `min_char_confidence` (weakest character).
 *
 * UK plates have no code group: the whole registration is in `plate_number_en`.
 */
final class PlateText implements \JsonSerializable
{
    use HasData;

    private array $data;

    /** @var PlateCharacter[] */
    public readonly array $characters;

    public function __construct(array $data)
    {
        $this->characters = array_map(
            fn (array $c) => PlateCharacter::fromArray($c),
            $data['characters'] ?? []
        );

        $this->data = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /** Full plate text in Latin characters (e.g. "S 2393" or "BK 24 XRF"). */
    public function fullEn(): string
    {
        return trim(($this->data['plate_code_en'] ?? '') . ' ' . ($this->data['plate_number_en'] ?? ''));
    }

    /** Full plate text in Arabic. Empty for plates with no Arabic text. */
    public function fullAr(): string
    {
        return trim(($this->data['plate_code_ar'] ?? '') . ' ' . ($this->data['plate_number_ar'] ?? ''));
    }

    /**
     * Whether every character was read with at least the given confidence.
     *
     * A plate number is not partially correct, so gate on the weakest character
     * rather than on the mean. Returns false when nothing was read.
     */
    public function isConfident(float $threshold = 0.5): bool
    {
        $min = $this->data['min_char_confidence'] ?? null;

        return $min !== null && $min >= $threshold;
    }

    public function __toString(): string
    {
        return $this->fullEn();
    }
}
