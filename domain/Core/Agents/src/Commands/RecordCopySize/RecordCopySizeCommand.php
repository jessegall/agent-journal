<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordCopySize;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Records how many bytes the agent's own copy of a project takes, or that it is gone.
 *
 * @extends AgentCommand<null>
 */
#[InternalCommand]
final readonly class RecordCopySizeCommand extends AgentCommand
{
    /**
     * @param  string  $agentId
     * @param  Option<int>  $bytes
     */
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public Option $bytes = new None(),
    ) {}
}
