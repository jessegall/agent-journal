<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * The time since a stored moment; none passed while the moment is not known.
 */
final class ElapsedTime extends JournalDto
{
    /**
     * @param  Option<string>  $since
     */
    public function __construct(
        public readonly Option $since,
    ) {}

    /**
     * The whole minutes until now.
     */
    public function minutes(): int
    {
        return $this->minutesAt(now());
    }

    /**
     * The whole minutes that had passed at the time.
     */
    public function minutesAt(Carbon $time): int
    {
        return $this->since
            ->map(static fn (string $since): int => (int) Carbon::parse($since)->diffInMinutes($time))
            ->getOrElse(0);
    }

    /**
     * Whether the seconds passed since a moment that is known.
     */
    public function isAtLeast(int $seconds): bool
    {
        $latest = now()->subSeconds($seconds);

        return $this->since
            ->filter(static fn (string $since): bool => Carbon::parse($since)->lessThanOrEqualTo($latest))
            ->isDefined();
    }
}
