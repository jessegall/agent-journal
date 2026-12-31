<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReturnToAccount;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Puts an agent back on the account it had, as its program did not start on the chosen one.
 *
 * @extends AgentCommand<AgentResource>
 */
final readonly class ReturnToAccountCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
