<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Support\RunningCommandReader;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Override;

/**
 * Reads how long the command that waits longest is in line for a place to run. Its limit is the setting after which the
 * main agent is warned of the line.
 */
final readonly class CommandWaitGauge implements HealthGauge
{
    public function __construct(private Settings $settings, private RunningCommandReader $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $first = Process::query()->queuedInBackground()->oldest('created_at')->limit(1)->option();
        $limit = 60 * max(1, $this->settings->numberOf(ProcessQueue::WARN_AFTER_MINUTES));

        if ($first->isEmpty()) {
            return new Some(new HealthReading(HealthMeasure::CommandWait, 0, $limit));
        }

        $waited = self::secondsQueued($first->get());

        return new Some(new HealthReading(HealthMeasure::CommandWait, $waited, $limit, $this->commands->causes()));
    }

    /**
     * The seconds since the command was put in line.
     */
    private static function secondsQueued(Process $process): float
    {
        return (float) $process->created_at?->diffInSeconds(now());
    }
}
