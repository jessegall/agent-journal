<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Sessions\Enums\TurnFailureCategory;
use Spatie\LaravelData\Data;

/**
 * Why a turn failed: its category and the reason the provider, the driver or the journal gave, cut to its limit.
 */
final class TurnFailure extends Data
{
    /**
     * The most characters a failure's reason keeps.
     */
    public const int REASON_CHARACTER_LIMIT = 500;

    public function __construct(
        public readonly TurnFailureCategory $category,
        public readonly string $reason,
    ) {}

    /**
     * A failure of the category, its reason cut to the limit.
     */
    public static function of(TurnFailureCategory $category, string $reason): self
    {
        $trimmed = trim($reason);
        $kept = mb_substr($trimmed, 0, self::REASON_CHARACTER_LIMIT);

        return new self($category, $kept);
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
