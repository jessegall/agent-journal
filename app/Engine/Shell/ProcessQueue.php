<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gives running slots to waiting processes in the order they were added. One slot beside those of the limit is only for
 * a short one, so it need not wait for the long ones.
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
     * Starts every server that waits, as one needs no slot, fills the slot for a short one and then the free slots with
     * the others, inside a transaction serialized by Process.
     *
     * @return Generator<int, StartProcess>
     */
    public function fill(): Generator
    {
        yield from $this->startAll(Process::query()->queuedInBackground()->servers()->get());

        yield from $this->fillShortSlot();

        yield from $this->fillFreeSlots();
    }

    /**
     * How many slots there are, without the one for a short process.
     */
    public function slotCount(): int
    {
        return max(1, $this->settings->numberOf(self::LIMIT));
    }

    /**
     * How many slots of the limit are used; the first short process that runs has the slot beside them.
     */
    public static function usedSlotCount(): int
    {
        $shortCount = Process::query()->usingQueueSlot()->short()->count();

        return Process::query()->usingQueueSlot()->count() - min(1, $shortCount);
    }

    /**
     * Starts the short process that waits longest, unless a short one runs.
     *
     * @return Generator<int, StartProcess>
     */
    private function fillShortSlot(): Generator
    {
        if (Process::query()->usingQueueSlot()->short()->exists()) {
            return;
        }

        $waiting = Process::query()->queuedInBackground()->short()->oldest('queue_order')->limit(1)->get();

        yield from $this->startAll($waiting);
    }

    /**
     * Starts the processes that wait longest, as many as there are free slots.
     *
     * @return Generator<int, StartProcess>
     */
    private function fillFreeSlots(): Generator
    {
        $free = $this->slotCount() - self::usedSlotCount();

        if ($free < 1) {
            return;
        }

        $waiting = Process::query()->queuedInBackground()->oldest('queue_order')->limit($free)->get();

        yield from $this->startAll($waiting);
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
