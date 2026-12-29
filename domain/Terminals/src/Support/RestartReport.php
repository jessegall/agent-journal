<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Shell\UnnamedProcessStopper;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Carbon;

/**
 * Takes the one report of a machine after a start of the journal: what it does not name of its chats has ended.
 */
final readonly class RestartReport
{
    /**
     * The seconds a process that just left the line has to reach its machine.
     */
    private const int HANDOVER_SECONDS = 30;

    public function __construct(
        private JournalStartReader $start,
        private TerminalProcessQueue $queue,
        private UnnamedProcessStopper $processes,
    ) {}

    /**
     * Stops what the report does not name of the chats of the reporting agent's owner. A process that began after the
     * journal started may be younger than the report, so it is left alone.
     *
     * @param  string  $actorId  the agent in the terminal that reports
     * @param  int  $reportedStart  the start of the journal the machine reports after
     * @param  list<string>  $folderRunIds
     * @param  list<string>  $aliveIds
     */
    public function record(string $actorId, int $reportedStart, array $folderRunIds, array $aliveIds): void
    {
        foreach ($this->start->startedAt() as $startedAt) {
            $before = Carbon::createFromTimestamp(min($startedAt, $reportedStart))->subSeconds(self::HANDOVER_SECONDS);

            $runIds = TerminalChat::query()->forOwnerOf($actorId)->whereIn('driver_run_id', $folderRunIds)
                ->pluck('driver_run_id')->map(strval(...))->values()->all();

            $waitingIds = $this->queue->waitingStartsAmong($runIds);

            $this->processes->stop($runIds, $aliveIds, $waitingIds, $before);
        }
    }
}
