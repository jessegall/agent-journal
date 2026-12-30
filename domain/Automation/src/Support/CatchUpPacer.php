<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;

/**
 * How fast an automation catches up with the times it missed, as the settings say.
 */
final readonly class CatchUpPacer
{
    /**
     * The setting with the minutes between two missed times of one automation.
     */
    public const string MINUTES_BETWEEN = 'automation.minutes_between_missed_times';

    /**
     * The setting with the most missed times one automation still runs for.
     */
    public const string MISSED_TIME_LIMIT = 'automation.most_missed_times';

    public function __construct(private Settings $settings) {}

    /**
     * The most missed times that still run, at least one; the ones before them are skipped.
     */
    public function most(): int
    {
        return max(1, $this->settings->numberOf(self::MISSED_TIME_LIMIT));
    }

    /**
     * When the next missed time may run after one that runs now, on the whole minute, as the clock of the journal
     * starts them.
     */
    public function nextStart(): CarbonImmutable
    {
        $minutes = max(1, $this->settings->numberOf(self::MINUTES_BETWEEN));

        return CarbonImmutable::now()->startOfMinute()->addMinutes($minutes);
    }
}
