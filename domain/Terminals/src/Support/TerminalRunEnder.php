<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\UsageLimitWords;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AssignmentReader;
use Domain\Terminals\Commands\RecordStartFailure\RecordStartFailureCommand;
use Domain\Terminals\Commands\ReportCutOffTurn\ReportCutOffTurnCommand;
use Domain\Terminals\Enums\CutOffCause;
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
        private StoppedAlongNoter $stoppedAlong,
        private AccountsApi $accounts,
    ) {}

    /**
     * Ends the run of the token, with a reason when it had to stop; false for a token of no run.
     *
     * @param  string  $token
     * @param  string  $failure
     * @param  list<string>  $stoppedProcessIds
     * @param  Option<string>  $usageReport
     * @param  Option<string>  $refusedAccountId  the account whose sign-in the provider refused
     * @return bool
     */
    public function end(
        string $token,
        string $failure,
        array $stoppedProcessIds = [],
        Option $usageReport = new None(),
        Option $refusedAccountId = new None(),
    ): bool {
        foreach ($this->runs->findFirst(DriverRunFilters::byToken($token)) as $run) {
            foreach ($usageReport as $report) {
                $this->usage->report($run, $report);
            }

            // Recorded while the run is open, so its agent is moved to another account before it ends.
            foreach ($refusedAccountId as $accountId) {
                foreach ($this->recordRefusedSignIn($run, $accountId) as $refusal) {
                    $failure = $refusal;
                }
            }

            $this->endRun($run, $failure);

            if ($run->type->is(DriverRunType::Terminal)) {
                $this->stoppedAlong->noteEndedWith($run->actorId, $run->createdAt);
            }

            if (Option::fromValue($failure)->isEmpty()) {
                $this->stoppedAlong->noteCutOff($run->id);
                $this->goOnWithoutTerminal($run);
            }

            if ($run->type->is(DriverRunType::Terminal) && $stoppedProcessIds !== []) {
                $this->lost->endConfirmed($run->id, $stoppedProcessIds);
            }

            return true;
        }

        return false;
    }

    /**
     * Records that the provider refused the sign-in of the account of the run's agent, and gives the words for it; none
     * for another account than its own.
     *
     * @param  DriverRunContract  $run
     * @param  string  $accountId
     * @return Option<string>
     */
    private function recordRefusedSignIn(DriverRunContract $run, string $accountId): Option
    {
        $isOfAgent = $this->agents->findFirst(AgentFilters::forActors($run->actorId))
            ->filter(static fn (AgentContract $agent): bool => $agent->accountId === $accountId)
            ->isDefined();

        if (! $isOfAgent) {
            return new None();
        }

        return $this->accounts->findById($accountId)->map(function (AccountContract $account): string {
            $this->commands->dispatch(new RecordRefusedSignInCommand($account->id));

            return AccountRefused::signInRefused($account->provider->label(), $account->label)->getMessage();
        });
    }

    /**
     * Has the agent of a closed terminal go on by itself when its turn was cut off.
     */
    private function goOnWithoutTerminal(DriverRunContract $run): void
    {
        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            if ($chat->goesOnAfterCutOff()) {
                $this->commands->dispatch(new ReportCutOffTurnCommand($chat->id, CutOffCause::ProgramEnded));
            }
        }
    }

    /**
     * Notifies the agent above one that dropped out as its provider has no room when the next try is.
     */
    public function tellOfNoRoom(string $token, string $failure): void
    {
        foreach ($this->runs->findFirst(DriverRunFilters::byToken($token)) as $run) {
            foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
                $this->agents->tellOfAgentWithoutRoom($chat->agent_actor_id, $failure);
            }
        }
    }

    /**
     * Says why the agent of the run could not go on, and ends the run unless it ended already.
     */
    public function endRun(DriverRunContract $run, string $failure): void
    {
        $this->holdOffAnotherStart($run, $failure);

        // Ending comes first: a run that dropped out is noted then, which what is reported after it depends on.
        $this->endIfOpen($run, hasFailed: Option::fromValue($failure)->isDefined());

        $this->sayWhy($run, $failure);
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
            // One that dropped out is started again first; its parent is notified only when that does not work.
            if ($this->agents->exists(AgentFilters::forActors($chat->agent_actor_id)->droppedOut())) {
                continue;
            }

            $standing = $this->assignments->standingWorkOf($chat->inbox_id, $chat->agent_actor_id);
            $turn = $chat->driverRun->turn();

            if (($standing->isEmpty() || $turn->lastId()->isEmpty()) && ! $this->hasFailure($chat, $failure)) {
                $this->agents->reportFailedStart($chat->agent_actor_id, $chat->inbox_id, $failure);
            }

            if (! $run->isEnded) {
                $this->log($run, $failure);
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
     * Logs why the run stopped. Agents read the log too, so what the provider says of a used up account stays out.
     */
    private function log(DriverRunContract $run, string $failure): void
    {
        $reason = UsageLimitWords::areIn($failure) ? 'The provider took no more work.' : $failure;

        Log::warning('A terminal agent stopped.', [
            'run' => $run->id,
            'reason' => $reason,
        ]);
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
    private function endIfOpen(DriverRunContract $run, bool $hasFailed): void
    {
        if ($run->isEnded) {
            return;
        }

        $this->commands->dispatch(new EndDriverRunCommand($run->id, $hasFailed));
    }
}
