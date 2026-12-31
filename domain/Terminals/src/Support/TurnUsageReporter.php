<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Contracts\RelayDriver;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\RunUsageRecorder;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Dto\ReportedTurn;
use Domain\Terminals\Models\TerminalChat;

/**
 * Takes in the use of an account that a run without a terminal reports with its requests.
 */
final readonly class TurnUsageReporter
{
    public function __construct(
        private DriverRegistry $drivers,
        private AgentsApi $agents,
        private AccountsApi $accounts,
        private RunUsageRecorder $recorder,
    ) {}

    /**
     * Records each turn of the report on its account; nothing for a run of a driver that reports no stream.
     */
    public function report(DriverRunContract $run, string $report): void
    {
        $turns = ReportedTurn::allIn($report);

        if ($turns === []) {
            return;
        }

        $driver = $this->drivers->driverFor($run->driver);

        if (! $driver instanceof RelayDriver) {
            return;
        }

        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

            foreach ($turns as $turn) {
                $this->recorder->record(
                    $this->accountOf($turn, $chat, $agent->accountId),
                    $run->id,
                    $turn->mark,
                    $driver->turnUsage($turn->lines),
                );
            }
        }
    }

    /**
     * The account the turn ran on: the one its login came from while the owner of the chat may use it, otherwise the
     * agent's.
     */
    private function accountOf(ReportedTurn $turn, TerminalChat $chat, string $agentAccountId): string
    {
        foreach ($turn->accountId as $accountId) {
            if ($this->accounts->exists(AccountFilters::allowedFor($chat->owner_id)->only($accountId))) {
                return $accountId;
            }
        }

        return $agentAccountId;
    }
}
