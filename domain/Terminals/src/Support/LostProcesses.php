<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\Dto\ShellCallProgress;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Ends the running processes of a terminal agent of which its waiter has nothing left, as their end never reached the
 * journal; a process that has just started is left alone, as its runner may not stand yet.
 */
final readonly class LostProcesses
{
    /**
     * The live header.
     */
    public const string LIVE_HEADER = 'Journal-Live-Processes';

    /**
     * The header with the commands of the chat of which something may still run.
     */
    public const string COMMANDS_HEADER = 'Journal-Live-Commands';

    /**
     * The seconds to start.
     */
    private const int START_SECONDS = 30;

    /**
     * The ended unseen.
     */
    private const int ENDED_UNSEEN = 137;

    /**
     * The seconds the journal remembers that the waiter named a command.
     */
    private const int NAMED_SECONDS = 86_400;

    public function __construct(
        private CommandBus $commands,
        private TerminalProcessQueue $queue,
        private ShellSegmentReader $segments,
        private Repository $cache,
    ) {}

    /**
     * The processes the waiter says live at the terminal; none from a waiter that sends no list, such as one of an older
     * bundle.
     *
     * @param  Request  $request
     * @return Option<list<string>>
     */
    public function liveIdsIn(Request $request): Option
    {
        return self::idsIn($request, self::LIVE_HEADER);
    }

    /**
     * Notes what still lives at the terminal and ends the run's processes that no longer do, leaving those whose start
     * still waits to arrive there; without a list from the waiter it ends none.
     */
    public function endFor(DriverRun $run, Request $request): void
    {
        foreach ($this->liveIdsIn($request) as $live) {
            $this->queue->noteRunning($live);

            $this->endUnseen($run->id, $live);
        }

        foreach (self::idsIn($request, self::COMMANDS_HEADER) as $live) {
            $this->endMovedWithout($run->id, $live);
        }
    }

    /**
     * Those of the processes whose start the terminal reported, or that ended. A command that starts subagents is no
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
        $seen = [...$live, ...$this->queue->waitingStartsOf($runId)];
        $before = now()->subSeconds(self::START_SECONDS);

        foreach (Process::query()->runningUnseenBy($runId, $seen, $before)->get() as $process) {
            if ($this->isGivenBefore($process, $before)) {
                $this->end($process->id);
            }
        }
    }

    /**
     * The ids the waiter sends in the header; none without the header, such as from an older bundle.
     *
     * @param  Request  $request
     * @param  string  $name
     * @return Option<list<string>>
     */
    private static function idsIn(Request $request, string $name): Option
    {
        return Option::fromValue($request->headers->get($name))
            ->filter(str_starts_with(?, 'ids='))
            ->map(static fn (string $header): array => array_values(array_filter(explode(',', substr($header, 4)))));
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
            if ($segment->startedAt->isEmpty() && in_array($segment->id, $live, strict: true)) {
                $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

                $this->commands->dispatch(new RecordShellSegmentSignalCommand($segment->id, $data));
            }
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
     * Ends the process as one whose end nobody saw.
     */
    private function end(string $processId): void
    {
        $data = FinishProcessData::new(self::ENDED_UNSEEN, __('terminals.lost_process_ended'));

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
