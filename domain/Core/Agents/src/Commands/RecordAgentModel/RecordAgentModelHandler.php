<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordAgentModel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(RecordAgentModelCommand::class)]
final readonly class RecordAgentModelHandler extends CommandHandler
{
    /**
     * Keeps the model on the agent of the actor; an actor that is no agent has none.
     */
    public function handle(RecordAgentModelCommand $command): void
    {
        foreach (Agent::query()->forActorId($command->actorId)->option() as $agent) {
            $agent->runOnReportedModel($command->model);
        }
    }
}
