<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Sharing\Exceptions\ShareDurationInvalid;
use Carbon\CarbonImmutable;

/**
 * How many minutes a share lasts: one minute to thirty days, seven days when the owner names none. A request fills in
 * the seven days before it builds the command, so the command always carries the minutes.
 *
 * @deprecated
 */
final readonly class ShareDuration
{
    public const int STANDARD_MINUTES = 10_080;

    private const int FEWEST_MINUTES = 1;

    private const int MOST_MINUTES = 43_200;

    private function __construct(private int $minutes) {}

    /**
     * @throws ShareDurationInvalid
     */
    public static function of(int $minutes): self
    {
        if (self::isOutsideDurationLimits($minutes)) {
            throw ShareDurationInvalid::of($minutes, self::FEWEST_MINUTES, self::MOST_MINUTES);
        }

        return new self($minutes);
    }

    public function deadlineFrom(CarbonImmutable $start): CarbonImmutable
    {
        return $start->addMinutes($this->minutes);
    }

    private static function isOutsideDurationLimits(int $minutes): bool
    {
        return $minutes < self::FEWEST_MINUTES || $minutes > self::MOST_MINUTES;
    }
}
