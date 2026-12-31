<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TakeChosenAccount;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Puts an agent on the account that was chosen while its program was open, as that program starts again.
 *
 * @extends AgentCommand<AgentResource>
 */
final readonly class TakeChosenAccountCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
