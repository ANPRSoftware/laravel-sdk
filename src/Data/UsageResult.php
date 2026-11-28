<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * Usage response: `tier`, `plan`, `credits`, `limits`, `usage_this_month`, `period_days`,
 * plus the typed `dailyUsage` rows.
 */
final class UsageResult implements \JsonSerializable
{
    use HasData;

    private array $data;

    /** @var DailyUsage[] */
    public readonly array $dailyUsage;

    public function __construct(array $data)
    {
        $this->dailyUsage = array_map(
            fn (array $d) => DailyUsage::fromArray($d),
            $data['daily_usage'] ?? []
        );

        $this->data = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /** Credit balance. One credit is one plate processed or one vehicle analyzed. */
    public function creditsRemaining(): int|float|null
    {
        return $this->data['credits']['balance'] ?? null;
    }

    /** Requests left under the monthly request ceiling. */
    public function requestsRemaining(): ?int
    {
        return $this->data['limits']['requests_remaining'] ?? null;
    }

    public function rateLimitPerMinute(): ?int
    {
        return $this->data['limits']['rate_limit_per_minute'] ?? null;
    }
}
