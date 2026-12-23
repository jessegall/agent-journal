<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use Generator;

/**
 * Gives running slots to waiting processes in the order they were added.
 */
final readonly class ProcessQueue
{
    /**
     * The limit.
     */
    public const string LIMIT = 'engine.processes_at_once';

    /**
     * The default limit.
     */
    public const int DEFAULT_LIMIT = 2;

    /**
     * The setting for the minutes the agents of one chat wait in line together before its main agent hears of it.
     */
    public const string WARN_AFTER_MINUTES = 'engine.process_line_warning_minutes';

    /**
     * The default of that setting.
     */
    public const int WARN_AFTER_MINUTES_DEFAULT = 15;

    public function __construct(private Settings $settings) {}

    /**
     * Fills free slots inside a transaction serialized by Process.
     *
     * @return Generator<int, StartProcess>
     */
    public function fill(): Generator
    {
        $limit = max(1, $this->settings->numberOf(self::LIMIT));
        $free = $limit - Process::query()->runningInBackground()->count();

        if ($free < 1) {
            return;
        }

        $waiting = Process::query()->queuedInBackground()->oldest('queue_order')->limit($free)->get();

        foreach ($waiting as $process) {
            $process->reserve();

            yield new StartProcess($process->id);
        }
    }
}
