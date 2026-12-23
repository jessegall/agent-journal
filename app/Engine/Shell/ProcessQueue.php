<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use Generator;
use Illuminate\Database\Eloquent\Collection;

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
     * The setting for the minutes agents wait in line together before the main agent above them is warned.
     */
    public const string WARN_AFTER_MINUTES = 'engine.process_line_warning_minutes';

    /**
     * The default of that setting.
     */
    public const int WARN_AFTER_MINUTES_DEFAULT = 15;

    public function __construct(private Settings $settings) {}

    /**
     * Starts every server that waits, as one needs no slot, and fills the free slots with the others, inside a
     * transaction serialized by Process.
     *
     * @return Generator<int, StartProcess>
     */
    public function fill(): Generator
    {
        yield from $this->startAll(Process::query()->queuedInBackground()->servers()->get());

        $limit = max(1, $this->settings->numberOf(self::LIMIT));
        $free = $limit - Process::query()->usingQueueSlot()->count();

        if ($free < 1) {
            return;
        }

        yield from $this->startAll(
            Process::query()->queuedInBackground()->oldest('queue_order')->limit($free)->get(),
        );
    }

    /**
     * Starts the processes, each reserved first.
     *
     * @param  Collection<int, Process>  $waiting
     * @return Generator<int, StartProcess>
     */
    private function startAll(Collection $waiting): Generator
    {
        foreach ($waiting as $process) {
            $process->reserve();

            yield new StartProcess($process->id);
        }
    }
}
