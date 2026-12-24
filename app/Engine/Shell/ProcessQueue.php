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
 * a short one, so it need not wait for the long ones. While one runs, the next starts only when the machine has the memory
 * free that it needs, unless a user turned that off.
 */
final readonly class ProcessQueue
{
    public const string LIMIT = 'engine.processes_at_once';

    /**
     * The limit where nobody knows what the machine has.
     */
    public const int DEFAULT_LIMIT = 2;

    /**
     * Whether a process waits until the memory it needs is free; without it, it starts as soon as it has a slot.
     */
    public const string WAITS_FOR_MEMORY = 'engine.processes_wait_for_memory';

    /**
     * The setting for the minutes agents wait in line together before the main agent above them is warned.
     */
    public const string WARN_AFTER_MINUTES = 'engine.process_line_warning_minutes';

    /**
     * The default of that setting.
     */
    public const int WARN_AFTER_MINUTES_DEFAULT = 15;

    public function __construct(
        private Settings $settings,
        private FreeMemoryReader $memory,
        private MemoryWaits $waits,
    ) {}

    /**
     * Starts every process that needs no slot, such as a server or one whose work runs on another machine, fills the slot
     * for a short one and then the free slots with the others, inside a transaction serialized by Process.
     *
     * @return Generator<int, StartProcess>
     */
    public function fill(): Generator
    {
        $slotless = Process::query()->queuedInBackground()->startingAtOnce()->get();

        yield from $this->startAll($slotless);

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
     * Starts the processes that wait longest, as many as there are free slots and as fit in the free memory. The first
     * always starts when no other runs, so the line never stands still.
     *
     * @return Generator<int, StartProcess>
     */
    private function fillFreeSlots(): Generator
    {
        $used = self::usedSlotCount();
        $free = $this->slotCount() - $used;

        if ($free < 1) {
            return;
        }

        $waiting = Process::query()->queuedInBackground()->oldest('queue_order')->limit($free)->get();

        foreach ($waiting as $place => $process) {
            if ($used + $place > 0 && $this->isHeldForMemory($process)) {
                return;
            }

            yield from $this->start($process);

            $this->waits->clear();
        }
    }

    /**
     * Whether the process has to wait for free memory; one that does is kept, so its agent reads why and the line is
     * tried again.
     */
    private function isHeldForMemory(Process $process): bool
    {
        if (! $this->settings->isOn(self::WAITS_FOR_MEMORY)) {
            return false;
        }

        foreach ($this->memory->shortageFor($process) as $shortage) {
            $this->waits->hold($process, $shortage);

            return true;
        }

        return false;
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
            yield from $this->start($process);
        }
    }

    /**
     * Reserves a slot for the process and starts it.
     *
     * @param  Process  $process
     * @return Generator<int, StartProcess>
     */
    private function start(Process $process): Generator
    {
        $process->reserve();

        $this->waits->release($process);

        yield new StartProcess($process->id);
    }
}
