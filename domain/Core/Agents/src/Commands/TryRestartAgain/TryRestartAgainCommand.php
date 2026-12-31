<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TryRestartAgain;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Starts an agent that was given up over, from the first try, as its Try again button does.
 *
 * @extends AgentCommand<void>
 */
#[PageCommand]
#[Policy(Agent::class, Authorize::Update)]
final readonly class TryRestartAgainCommand extends AgentCommand
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
    ) {}
}
