<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DeleteAgent;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;

/**
 * Deletes an agent; its actor stays.
 * Never mark it ChangesOwnRows: only at the serializable level is no child agent linked between its read and its delete.
 *
 * @extends AgentCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Agent::class, Authorize::Delete)]
#[Atomic]
final readonly class DeleteAgentCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public DeleteAgentData $data,
    ) {}
}
