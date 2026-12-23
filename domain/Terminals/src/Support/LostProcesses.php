<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Illuminate\Http\Request;

/**
 * Ends the running processes of a terminal agent whose runner its waiter no longer has, as their end never reached the
 * journal; a process that has just started is left alone, as its runner may not stand yet.
 */
final readonly class LostProcesses
{
    /**
     * The live header.
     */
    public const string LIVE_HEADER = 'Journal-Live-Processes';

    /**
     * The seconds to start.
     */
    private const int SECONDS_TO_START = 30;

    /**
     * The ended unseen.
     */
    private const int ENDED_UNSEEN = 137;

    public function __construct(
        private CommandBus $commands,
        private TerminalProcessQueue $queue,
        private ShellSegmentReader $segments,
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
        $header = (string) $request->header(self::LIVE_HEADER, '');

        if (! str_starts_with($header, 'ids=')) {
            return None::create();
        }

        return new Some(array_values(array_filter(explode(',', substr($header, 4)))));
    }

    /**
     * Notes what still lives at the terminal and ends the run's processes that no longer do, leaving those whose start
     * still waits to arrive there; without a list from the waiter it ends none.
     */
    public function endFor(DriverRun $run, Request $request): void
    {
        foreach ($this->liveIdsIn($request) as $live) {
            $this->queue->noteRunning($live);

            $seen = [...$live, ...$this->queue->waitingStartsOf($run->id)];
            $before = now()->subSeconds(self::SECONDS_TO_START);
            $lost = Process::query()->runningUnseenBy($run->id, $seen, $before)->pluck('id');

            foreach ($lost as $processId) {
                $data = FinishProcessData::new(self::ENDED_UNSEEN, __('terminals.lost_process_ended'));

                $this->commands->dispatch(new FinishProcessCommand((string) $processId, $data));
            }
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
     * Whether the terminal reported the start of a command that is no process of the agent.
     */
    private function hasReportedStart(string $processId): bool
    {
        return $this->segments->segment($processId)
            ->filter(static fn (ShellSegmentTime $time): bool => $time->startedAt->isDefined())
            ->isDefined();
    }
}
