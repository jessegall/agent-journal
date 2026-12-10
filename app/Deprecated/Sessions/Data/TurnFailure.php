<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Sessions\Enums\TurnFailureCategory;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * Why and when a turn failed: its category and the reason the provider, the driver or the journal gave, cut to its
 * limit.
 *
 * @deprecated
 */
final class TurnFailure extends Data
{
    /**
     * The most characters a failure's reason keeps.
     */
    public const int REASON_CHARACTER_LIMIT = 500;

    /**
     * @param  string  $failedAt  When the turn failed, as an ISO 8601 time.
     */
    public function __construct(
        public readonly TurnFailureCategory $category,
        public readonly string $reason,
        public readonly string $failedAt,
    ) {}

    /**
     * A failure of the category now, its reason cut to the limit.
     */
    public static function of(TurnFailureCategory $category, string $reason): self
    {
        $trimmed = trim($reason);
        $kept = mb_substr($trimmed, 0, self::REASON_CHARACTER_LIMIT);

        $now = CarbonImmutable::now()->toIso8601String();

        return new self($category, $kept, $now);
    }

    /**
     * Whether a turn that failed so leaves its session needing the owner's recovery before it runs again.
     */
    public function isRecoveryRequired(): bool
    {
        return $this->category->isRecoveryRequired();
    }

    /**
     * The provider ended the turn as failed, with the reason it gave.
     */
    public static function providerFailed(string $reason): self
    {
        return self::of(TurnFailureCategory::ProviderFailed, $reason);
    }

    /**
     * The driver's connection to the provider broke while the turn ran.
     */
    public static function driverLost(string $reason): self
    {
        return self::of(TurnFailureCategory::DriverLost, $reason);
    }

    /**
     * The provider did not end the interrupted turn within the seconds it was given.
     */
    public static function interruptOutlasted(int $seconds): self
    {
        return self::of(
            TurnFailureCategory::TimedOut,
            "The provider did not end the turn within {$seconds} seconds of its interrupt.",
        );
    }

    /**
     * The same failure, for a turn whose prompt the provider never took: nobody can know whether it ran.
     */
    public function asOutcomeUnknown(): self
    {
        return self::of(TurnFailureCategory::OutcomeUnknown, $this->reason);
    }
}
