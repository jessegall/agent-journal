<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Exceptions\ForegroundSecondsInvalid;
use Illuminate\Container\Attributes\Config;

/**
 * How many seconds an agent waits on a timed command before its run goes on with a numbered output, as the settings
 * hold it; an admission snapshots it, so a change reaches only later admissions.
 *
 * @deprecated
 */
final readonly class ForegroundDeadline
{
    public const int FEWEST_SECONDS = 1;

    public const int MOST_SECONDS = 300;

    public function __construct(
        #[Config('journal.processes.foreground_seconds')]
        private int $seconds,
    ) {}

    /**
     * @throws ForegroundSecondsInvalid
     */
    public function seconds(): int
    {
        if ($this->isOutsideForegroundLimits()) {
            throw ForegroundSecondsInvalid::outOfRange($this->seconds, self::FEWEST_SECONDS, self::MOST_SECONDS);
        }

        return $this->seconds;
    }

    private function isOutsideForegroundLimits(): bool
    {
        return $this->seconds < self::FEWEST_SECONDS || $this->seconds > self::MOST_SECONDS;
    }
}
