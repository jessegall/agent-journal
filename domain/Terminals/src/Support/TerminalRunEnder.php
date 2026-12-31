<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AssignmentReader;
use Domain\Terminals\Commands\RecordStartFailure\RecordStartFailureCommand;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\Log;

/**
 * Ends the run of a chat in a terminal, and says why its agent could not go on: to the parent that waits for its work, or
 * else in the chat.
 */
#[Scoped]
final readonly class TerminalRunEnder
{
    public function __construct(
        private CommandBus $commands,
        private AssignmentReader $assignments,
        private AgentsApi $agents,
        private DriverRunStore $runs,
        private LostProcesses $lost,
        private TurnUsageReporter $usage,
    ) {}

    /**
     * Ends the run of the token, with a reason when it had to stop; false for a token of no run.
     *
     * @param  string  $token
     * @param  string  $failure
     * @param  list<string>  $stoppedProcessIds
     * @param  string  $usageReport
     * @return bool
     */
    public function end(string $token, string $failure, array $stoppedProcessIds = [], string $usageReport = ''): bool
    {
        foreach ($this->runs->findFirst(DriverRunFilters::byToken($token)) as $run) {
            $this->usage->report($run, $usageReport);
            $this->endRun($run, $failure);

            if ($run->type->is(DriverRunType::Terminal) && $stoppedProcessIds !== []) {
                $this->lost->endConfirmed($run->id, $stoppedProcessIds);
            }

            return true;
        }

        return false;
    }

    /**
     * Says why the agent of the run could not go on, and ends the run unless it ended already.
     */
    public function endRun(DriverRunContract $run, string $failure): void
    {
        $this->sayWhy($run, $failure);
        $this->holdOffAnotherStart($run, $failure);

        $this->endIfOpen($run);
    }

    /**
     * Keeps the reason with a chat that ran without a terminal, so it is not started again only to fail the same way.
     */
    private function holdOffAnotherStart(DriverRunContract $run, string $failure): void
    {
        if (Option::fromValue($failure)->isEmpty()) {
            return;
        }

        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            $this->commands->dispatch(new RecordStartFailureCommand($chat->id, $failure));
        }
    }

    /**
     * Says why the agent could not go on, once for a run and also when its session ended the run first; nothing for one
     * that ended well.
     */
    private function sayWhy(DriverRunContract $run, string $failure): void
    {
        if (Option::fromValue($failure)->isEmpty()) {
            return;
        }

        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            $standing = $this->assignments->standingWorkOf($chat->inbox_id, $chat->agent_actor_id);
            $turn = $chat->driverRun->turn();

            if (($standing->isEmpty() || $turn->lastId()->isEmpty()) && ! $this->hasFailure($chat, $failure)) {
                $this->agents->reportFailedStart($chat->agent_actor_id, $chat->inbox_id, $failure);
            }

            if (! $run->isEnded) {
                Log::warning('A terminal agent stopped.', [
                    'run' => $run->id,
                    'reason' => $failure,
                ]);
            }

            foreach ($standing as $work) {
                $this->agents->reportStoppedWork(
                    $work->id,
                    $run->id,
                    __('terminals.started_agent.stopped', ['reason' => $failure]),
                    $turn->isUnfinished(),
                );
            }
        }
    }

    /**
     * Whether this failure is already shown on the agent's start.
     */
    private function hasFailure(TerminalChat $chat, string $failure): bool
    {
        $starts = $this->agents->findAgentStarts(AgentStartFilters::inInbox($chat->inbox_id));
        $start = Option::fromValue($starts->firstWhere('actorId', $chat->agent_actor_id));

        foreach ($start as $found) {
            foreach ($found->failure as $reason) {
                return $reason->reason === $failure;
            }
        }

        return false;
    }

    /**
     * Ends the run unless it ended already.
     */
    private function endIfOpen(DriverRunContract $run): void
    {
        if ($run->isEnded) {
            return;
        }

        $this->commands->dispatch(new EndDriverRunCommand($run->id));
    }
}
