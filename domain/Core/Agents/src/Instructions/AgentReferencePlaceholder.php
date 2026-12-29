<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Override;

/**
 * The number and the id of the agent the instructions are for; none for an actor that is no agent.
 */
#[PlaceholderKey('agent.reference')]
final readonly class AgentReferencePlaceholder implements InstructionPlaceholder
{
    public function __construct(private WalkedAgentReader $agents) {}

    #[Override]
    public function description(): string
    {
        return __('agents.instructions.placeholders.agent_reference');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        return $this->agents->agentOf($actor->actorId())->map(
            static fn (Agent $agent): string => __('agents.instructions.placeholders.agent_reference_value', [
                'number' => $agent->number,
                'id' => $agent->id,
            ]),
        );
    }
}
