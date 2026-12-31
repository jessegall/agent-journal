<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\MoveBusyTurn;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\MoveBusyTurnData;
use Domain\Core\Agents\Models\Agent;

/**
 * Has one turn of the agent go on with another model or account, as its provider does not answer. What the agent itself is
 * set to stays.
 *
 * @extends AgentCommand<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class MoveBusyTurnCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public MoveBusyTurnData $data,
    ) {}
}
