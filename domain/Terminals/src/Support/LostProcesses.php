<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use Illuminate\Http\Request;

/**
 * Ends the running processes of a terminal agent whose runner its waiter no longer has, as their end never reached the
 * journal; a process that has just started is left alone, as its runner may not stand yet.
 */
final readonly class LostProcesses
{
    public const string LIVE_HEADER = 'Journal-Live-Processes';

    private const int SECONDS_TO_START = 30;

    private const int ENDED_UNSEEN = 137;

    public function __construct(private CommandBus $commands) {}

    /**
     * Ends the agent's lost processes; a waiter that sends no list, such as one of an older bundle, ends none.
     */
    public function endFor(DriverRun $run, Request $request): void
    {
        $header = (string) $request->header(self::LIVE_HEADER, '');

        if (! str_starts_with($header, 'ids=')) {
            return;
        }

        $liveIds = array_values(array_filter(explode(',', substr($header, 4))));
        $before = now()->subSeconds(self::SECONDS_TO_START);
        $lost = Process::query()->runningUnseenBy($run->actor_id, $liveIds, $before)->pluck('id');

        foreach ($lost as $processId) {
            $data = FinishProcessData::new(self::ENDED_UNSEEN, __('terminals.lost_process_ended'));

            $this->commands->dispatch(new FinishProcessCommand((string) $processId, $data));
        }
    }
}
