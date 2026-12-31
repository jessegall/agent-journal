<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Contracts\ProcessPlaceSource;
use App\Engine\Shell\Dto\LinePlace;
use App\Engine\Shell\Dto\LineShortage;
use App\Engine\Shell\Dto\ProcessMemoryNeed;
use App\Engine\Shell\Enums\LineShortageCause;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use Generator;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use stdClass;

/**
 * Gives running slots to waiting processes in their order, with slots of their own for short ones. In a lane the next
 * one starts only with its memory free, and a long one only while the processor has room, unless a user turned that off.
 */
#[Scoped]
final readonly class ProcessQueue
{
    public const string LIMIT = 'engine.processes_at_once';

    /**
     * The limit where nobody knows what the machine has.
     */
    public const int DEFAULT_LIMIT = 2;

    /**
     * The setting for how many short processes run at once beside those of the limit.
     */
    public const string SHORT_LIMIT = 'engine.short_processes_at_once';

    /**
     * How many short processes run at once for each long one, until a user chooses their number.
     */
    public const int SHORT_PER_LONG = 2;

    /**
     * Whether a process waits until the memory it needs is free; without it, it starts as soon as it has a slot.
     */
    public const string WAITS_FOR_MEMORY = 'engine.processes_wait_for_memory';

    /**
     * Whether a long process waits while the processor is full and another long one runs.
     */
    public const string WAITS_FOR_PROCESSOR = 'engine.processes_wait_for_processor';

    /**
     * The setting for the minutes agents wait in line together before the main agent above them is warned.
     */
    public const string WARN_AFTER_MINUTES = 'engine.process_line_warning_minutes';

    /**
     * The default of that setting.
     */
    public const int WARN_AFTER_MINUTES_DEFAULT = 15;

    private const string SHARED_HOST = 'shared';

    public function __construct(
        private Settings $settings,
        private FreeMemoryReader $memory,
        private LineWaits $waits,
        private ProcessPlaceResolver $places,
        #[Config('journal.on_server')]
        private bool $isOnServer,
    ) {}

    /**
     * Starts every process that needs no slot, such as a server or one whose work runs on another machine, fills the slots
     * for short ones and then the free slots with the others, inside a transaction serialized by Process.
     *
     * @return Generator<int, StartProcess>
     */
    public function fill(): Generator
    {
        $slotless = Process::query()->queuedInBackground()->startingAtOnce()->get();

        yield from $this->startAll($slotless);

        $lines = Process::query()->queuedInBackground()->distinct()->toBase()->get(['execution_host', 'place']);

        yield from $this->fillPlaces($lines->whereNotNull('place'));

        $hosts = $lines->whereNull('place')->pluck('execution_host');

        if ($hosts->isEmpty()) {
            return;
        }

        $usedSlots = Process::query()->usingQueueSlot()->toBase()
            ->selectRaw('coalesce(execution_host, ?) as host', [self::SHARED_HOST])
            ->selectRaw('count(*) as used, count(*) filter (where is_short) as short')
            ->groupBy('execution_host')
            ->get()
            ->keyBy('host');

        $shortLimit = $this->shortSlotCount();
        $longLimit = $this->slotCount();
        $starting = $this->memory->startingCommands();

        foreach ($hosts as $id) {
            $host = Option::fromValue($id);
            $key = $host->getOrElse(self::SHARED_HOST);
            $slots = Option::fromValue($usedSlots->get($key));
            $shortCount = $slots->map(static fn (stdClass $row): int => (int) $row->short)->getOrElse(0);
            $usedShort = min($shortLimit, $shortCount);
            $used = $slots->map(static fn (stdClass $row): int => (int) $row->used)->getOrElse(0);
            $usedLong = $used - $usedShort;
            $gate = new ProcessorGate($used - $shortCount);
            $waiting = Process::query()->queuedInBackground()->onExecutionHost($host);
            $short = $waiting->clone()->short();

            yield from $this->startWithin($short, $usedShort, $shortLimit, $starting, $gate);
            yield from $this->startWithin($waiting, $usedLong, $longLimit, $starting, $gate);
        }
    }

    /**
     * Starts a new process that takes no place in the line, and reads nothing of the line: nobody waits behind it, and
     * what other agents do in the line cannot undo its start.
     *
     * @param  Process  $process
     * @return Generator<int, StartProcess>
     */
    public function startNew(Process $process): Generator
    {
        $process->startWithoutPlace();

        yield new StartProcess($process->id);
    }

    /**
     * Whether the machine has room beside what runs: the processor is not full, nothing waits in line and a slot is free.
     */
    public function hasRoomToSpare(): bool
    {
        if (HealthAlert::isOpen(HealthMeasure::Processor)) {
            return false;
        }

        if (Process::query()->queuedInBackground()->besideTheAgent()->exists()) {
            return false;
        }

        return $this->usedSlotCount() < $this->slotCount();
    }

    /**
     * How many slots there are, without those for short processes.
     */
    public function slotCount(): int
    {
        return max(1, $this->settings->numberOf(self::LIMIT));
    }

    /**
     * How many slots there are for short processes: what a user chose, else a number that follows the other slots.
     */
    public function shortSlotCount(): int
    {
        return max(1, $this->settings->numberOf(self::SHORT_LIMIT));
    }

    /**
     * The ids of the processes that have the slots for short ones: the short ones that run longest.
     *
     * @param  Option<string>  $host
     * @return list<string>
     */
    public function shortSlotHolderIds(Option $host = new None()): array
    {
        $running = Process::query()->usingQueueSlot()->onExecutionHost($host)->short();

        return $running->oldest('started_at')->oldest('id')->limit($this->shortSlotCount())->pluck('id')->values()->all();
    }

    /**
     * How many slots of the limit are used; a short process uses one only when those for short ones are taken.
     *
     * @param  Option<string>  $host
     * @param  Option<list<string>>  $shortSlotHolderIds  those already read; none when they still have to be
     * @return int
     */
    public function usedSlotCount(Option $host = new None(), Option $shortSlotHolderIds = new None()): int
    {
        return Process::query()->usingQueueSlot()->onExecutionHost($host)->count()
            - $shortSlotHolderIds->map(count(...))->getOrCall(fn (): int => count($this->shortSlotHolderIds($host)));
    }

    /**
     * The number of processes still in line on each of the execution hosts; one without any is left out.
     *
     * @param  list<string>  $ids
     * @return array<string, int>
     */
    public static function waitingOnExecutionHosts(array $ids): array
    {
        return Process::query()->queuedInBackground()->besideTheAgent()->whereIn('execution_host', $ids)->toBase()
            ->selectRaw('execution_host, count(*) as waiting')->groupBy('execution_host')
            ->pluck('waiting', 'execution_host')->map(static fn (mixed $waiting): int => (int) $waiting)->all();
    }

    /**
     * Fills the free places of the machines of each place that processes wait for; one whose domain is off stays in line.
     *
     * @param  SupportCollection<int, stdClass>  $lines  the key and machine of each that is waited for
     * @return Generator<int, StartProcess>
     */
    private function fillPlaces(SupportCollection $lines): Generator
    {
        foreach ($lines->groupBy('place') as $key => $waited) {
            foreach ($this->places->find((string) $key) as $source) {
                yield from $this->fillPlace($source, $waited->pluck('execution_host')->values()->all());
            }
        }
    }

    /**
     * Gives each machine the oldest processes that wait for it, as many as it has room for beside those it runs.
     *
     * @param  ProcessPlaceSource  $source
     * @param  list<string>  $machineIds
     * @return Generator<int, StartProcess>
     */
    private function fillPlace(ProcessPlaceSource $source, array $machineIds): Generator
    {
        $taken = Process::query()->takingPlaceOf($source->key())->toBase()
            ->selectRaw('execution_host, count(*) as used')
            ->groupBy('execution_host')
            ->pluck('used', 'execution_host');

        foreach ($source->rooms($machineIds) as $room) {
            $free = $room->places - (int) $taken->get($room->machineId, 0);

            if ($free < 1) {
                continue;
            }

            $ready = Process::query()->readyForMachine($source->key(), $room->machineId);

            yield from $this->startAll($ready->oldest('queue_order')->limit($free)->get());
        }
    }

    /**
     * Starts the oldest of the waiting processes until the slots are used or the memory is, passing over long ones while the
     * processor is full. The first always starts when nothing holds a slot, so the line never stands still.
     *
     * @param  Builder<Process>  $waiting
     * @param  int  $used  how many of the slots are used now
     * @param  int  $slotCount
     * @param  StartingCommands  $starting
     * @param  ProcessorGate  $gate
     * @return Generator<int, StartProcess>
     */
    private function startWithin(
        Builder $waiting,
        int $used,
        int $slotCount,
        StartingCommands $starting,
        ProcessorGate $gate,
    ): Generator {
        if ($used >= $slotCount) {
            return;
        }

        foreach ($waiting->oldest('queue_order')->limit($slotCount - $used)->get() as $place => $process) {
            if ($used + $place > 0 && $this->isHeldForMemory($process, $starting)) {
                return;
            }

            if ($this->isHeldForProcessor($process, $gate)) {
                continue;
            }

            yield from $this->start($process);

            if (! $process->is_short) {
                $gate->recordLongStart();
            }

            $starting->recordReservation($process->expectedBytes(), $process->repeat_key);

            $this->waits->clear(LinePlace::of($process));
        }
    }

    /**
     * Whether the process has to wait for free memory; one that does is kept, so its agent reads why and the line is
     * tried again.
     */
    private function isHeldForMemory(Process $process, StartingCommands $starting): bool
    {
        if (! $this->settings->isOn(self::WAITS_FOR_MEMORY)) {
            return false;
        }

        $terminalActorId = Option::when(! $process->isJournalWork(), $process->machineActorId(...));

        $need = new ProcessMemoryNeed(
            $process->expectedBytes(),
            $process->repeat_key,
            $terminalActorId,
            $process->worksInAgentContainer(),
        );

        foreach ($this->memory->shortageFor($need, $starting) as $shortage) {
            return $this->held($process, $shortage);
        }

        return false;
    }

    /**
     * Whether the process has to wait for the processor of the journal, which neither a connected machine nor the terminal
     * of a server uses; one that does is kept, as for memory.
     */
    private function isHeldForProcessor(Process $process, ProcessorGate $gate): bool
    {
        if (! $this->settings->isOn(self::WAITS_FOR_PROCESSOR) || $process->is_short || ! $gate->isShut()) {
            return false;
        }

        if (! $process->runsOnJournalMachine($this->isOnServer)) {
            return false;
        }

        return $this->held($process, new LineShortage(LineShortageCause::Processor));
    }

    /**
     * Keeps the process in the line for what it is short of; always true.
     */
    private function held(Process $process, LineShortage $shortage): true
    {
        $this->waits->hold(LinePlace::of($process), $shortage);

        return true;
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

        $place = LinePlace::of($process);

        $this->waits->release($place);

        yield new StartProcess($process->id);
    }
}
