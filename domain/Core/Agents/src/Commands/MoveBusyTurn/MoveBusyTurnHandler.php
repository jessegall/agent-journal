<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\MoveBusyTurn;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;

#[Handles(MoveBusyTurnCommand::class)]
final readonly class MoveBusyTurnHandler extends CommandHandler
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * Has the agent say where its turn goes on, and a start of it that still runs say which model has no room.
     */
    public function handle(MoveBusyTurnCommand $command, Agent $agent): void
    {
        $agent->moveBusyTurn($command->data);

        $running = AgentStart::query()->forActor($agent)->withStatus(AgentStartStatus::Running)->get();

        foreach ($running as $start) {
            $start->waitForProvider($this->waitFor($command->data->busy));
        }
    }

    /**
     * The wait for a model that has no room.
     */
    private function waitFor(UsedChoiceData $busy): AgentWaitData
    {
        $models = $this->providers->of($busy->provider)->models();

        return AgentWaitData::for(AgentWaitReason::ProviderBusy, new Some($models->labelOf($busy->model)));
    }
}
