<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * What a UK registration mark says about itself: `valid`, `format`, `format_candidates`,
 * `nation`, `region`, `period`, `period_from`, `period_to`, `personalised_tag`.
 *
 * Decoded from the plate text, so it is only as good as the read. The period is when
 * marks with that age identifier were first issued, not the age of the vehicle.
 */
final class UkMark implements \JsonSerializable
{
    use HasData;

    public function __construct(
        private readonly array $data,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /** False when the text read is not a valid UK registration mark. */
    public function isValid(): bool
    {
        return (bool) ($this->data['valid'] ?? false);
    }
}
