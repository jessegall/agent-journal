<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordAgentModel;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Records the model the agent of the actor works on now; only a report of its driver sends it.
 *
 * @extends AgentCommand<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordAgentModelCommand extends AgentCommand
{
    public function __construct(
        public string $actorId,
        public string $model,
    ) {}
}
