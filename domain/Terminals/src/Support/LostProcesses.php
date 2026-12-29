<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\Dto\ShellCallProgress;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Domain\Terminals\Enums\WaiterHeader;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Container\Attributes\Scoped;

/**
 * Ends the running processes of a terminal agent of which its waiter has nothing left, as their end never reached the
 * journal; a process that has just started is left alone, as its runner may not stand yet.
 */
#[Scoped]
final readonly class LostProcesses
{
    /**
     * The seconds to start.
     */
    private const int START_SECONDS = 30;

    /**
     * The seconds the journal remembers that the waiter named a command.
     */
    private const int NAMED_SECONDS = 86_400;

    public function __construct(
        private CommandBus $commands,
        private TerminalProcessQueue $queue,
        private TerminalProcessReports $reports,
        private ShellSegmentReader $segments,
        private Repository $cache,
    ) {}

    /**
     * The processes the waiter says live at the terminal; none from a waiter that sends no list, such as one of an
     * older bundle.
     *
     * @param  Request  $request
     * @return Option<list<string>>
     */
    public function liveIdsIn(Request $request): Option
    {
        return self::idsIn($request, WaiterHeader::LiveProcesses);
    }

    /**
     * Notes what still lives at the terminal and ends the run's processes that no longer do, leaving those whose start
     * still waits to arrive there; without a list from the waiter it ends none.
     */
    public function endFor(string $runId, Request $request): void
    {
        foreach ($this->liveIdsIn($request) as $live) {
            $this->reports->noteRunning($live);

            $this->endUnseen($runId, $live);
        }

        foreach (self::idsIn($request, WaiterHeader::LiveCommands) as $live) {
            $this->endMovedWithout($runId, $live);
        }
    }

    /**
     * Finishes the run's confirmed stops that the terminal has not reported separately.
     *
     * @param  string  $runId
     * @param  list<string>  $processIds
     * @return void
     */
    public function endConfirmed(string $runId, array $processIds): void
    {
        foreach (array_chunk($processIds, 500) as $ids) {
            $running = Process::query()->inHostRun($runId)->runningInBackground()->startedByTool()
                ->whereKey($ids)->whereNotNull('stop_requested_at')->pluck('id');

            foreach ($running as $id) {
                try {
                    $this->end($id);
                } catch (ProcessRefused $refused) {
                    report($refused);
                }
            }
        }
    }

    /**
     * Those of the processes whose start the terminal reported, or that ended. A command that starts child agents is no
     * process of the agent, so only its segment proves the start.
     *
     * @param  list<string>  $processIds
     * @return list<string>
     */
    public function startedAmong(array $processIds): array
    {
        if ($processIds === []) {
            return [];
        }

        $processes = Process::query()->whereKey($processIds);
        $started = $processes->clone()->reportedStarted()->pluck('id')->map(strval(...))->values()->all();
        $others = array_diff($processIds, $processes->pluck('id')->map(strval(...))->all());

        return [...$started, ...array_filter($others, $this->hasReportedStart(...))];
    }

    /**
     * Ends the run's processes that are not among those that live, once their start had the time to arrive.
     *
     * @param  string  $runId
     * @param  list<string>  $live
     */
    private function endUnseen(string $runId, array $live): void
    {
        $before = now()->subSeconds(self::START_SECONDS);
        $unseen = Process::query()->runningUnseenBy($runId, $live, $before)->get();

        // Almost every report of a terminal names all that runs, and then nothing more is asked.
        if ($unseen->isEmpty()) {
            return;
        }

        $lost = $unseen->except($this->queue->waitingStartsOf($runId))
            ->filter($this->isGivenBefore(?, $before));

        foreach ($lost as $process) {
            $this->end($process->id);
        }
    }

    /**
     * The ids the waiter sends in the header; none without the header, such as from an older bundle.
     *
     * @param  Request  $request
     * @param  WaiterHeader  $header
     * @return Option<list<string>>
     */
    private static function idsIn(Request $request, WaiterHeader $header): Option
    {
        return $header->in($request)
            ->filter(str_starts_with(?, 'ids='))
            ->map(static fn (string $ids): array => array_values(array_filter(explode(',', substr($ids, 4)))));
    }

    /**
     * Whether the terminal had the start of the process before the moment. One that just left the line is running
     * already, while its start is still on its way.
     */
    private function isGivenBefore(Process $process, Carbon $before): bool
    {
        return $process->started_at->isDefined() || $this->segments->segment($process->id)
            ->filter(static fn (ShellSegmentTime $time): bool => $time->startedAt->isDefined())
            ->filterNot(static fn (ShellSegmentTime $time): bool => $time->isRunningSince($before))
            ->isDefined();
    }

    /**
     * Ends the shell commands of the run its driver moved to the background that should still run, though the waiter
     * has nothing left of them, and records the start of a segment that never reached the journal.
     *
     * @param  string  $runId
     * @param  list<string>  $live
     */
    private function endMovedWithout(string $runId, array $live): void
    {
        foreach (Process::query()->movedToBackgroundIn($runId)->get() as $process) {
            $progress = $this->segments->segmentsOfCall($process->tool_call_id);

            $this->recordLostStarts($progress, $live);

            if ($this->isEachLost($progress->running(), $live)) {
                $this->end($process->id);
            }
        }
    }

    /**
     * Records the start of each segment the waiter names of which neither the start nor the end was reported.
     *
     * @param  ShellCallProgress  $progress
     * @param  list<string>  $live
     */
    private function recordLostStarts(ShellCallProgress $progress, array $live): void
    {
        foreach ($progress->withoutEnd() as $segment) {
            if ($segment->startedAt->isDefined() || ! in_array($segment->id, $live, strict: true)) {
                continue;
            }

            $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

            $this->commands->dispatch(new RecordShellSegmentSignalCommand($segment->id, $data));
        }
    }

    /**
     * Whether each of the segments that should run is gone from the list of the waiter, which named it before. One the
     * waiter never named may run without the file the list is made of; one that just started may not stand in it yet.
     *
     * @param  list<ShellSegmentTime>  $running
     * @param  list<string>  $live
     * @return bool
     */
    private function isEachLost(array $running, array $live): bool
    {
        $lost = 0;
        $before = now()->subSeconds(self::START_SECONDS);

        foreach ($running as $segment) {
            $key = "terminal-command:{$segment->id}";

            if (in_array($segment->id, $live, strict: true)) {
                $this->cache->put($key, true, self::NAMED_SECONDS);
            } elseif ($this->cache->has($key) && ! $segment->isRunningSince($before)) {
                $lost++;
            }
        }

        return $lost > 0 && $lost === count($running);
    }

    /**
     * Ends the process as one whose end nobody saw: with what it printed and no exit code, as the journal does not know
     * the code it ended with.
     */
    private function end(string $processId): void
    {
        $data = FinishProcessData::new(output: $this->reports->outputOf($processId));

        $this->commands->dispatch(new FinishProcessCommand($processId, $data));
    }

    /**
     * Whether the terminal reported the start of a command that is no process of the agent.
     */
    private function hasReportedStart(string $processId): bool
    {
        return $this->segments->segment($processId)
            ->filter(static fn (ShellSegmentTime $time): bool => $time->startedAt->isDefined())
            ->isDefined();
    }
}
