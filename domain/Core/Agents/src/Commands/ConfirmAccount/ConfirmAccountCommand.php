<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ConfirmAccount;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Has an agent stay on the account it works on, as that answered it.
 *
 * @extends AgentCommand<AgentResource>
 */
final readonly class ConfirmAccountCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
