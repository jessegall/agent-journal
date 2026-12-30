<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Mcp\Attributes\StartsAgent;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Events\AgentAbilitiesSwitched;
use Override;

/**
 * Refuses every tool that starts an agent, for as long as a user has that switched off. Agents it started go on.
 */
#[State(AgentActorType::class, 'agents.no_starts', uniqueBy: new Some([]))]
final class NoStartsState extends ActorState implements ToolRuleSource
{
    /**
     * Whether the user switched it on again.
     */
    public bool $isAllowedAgain = false;

    public function __construct(private readonly ToolIndex $tools) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isAllowedAgain;
    }

    /**
     * Refuses the driver's own tools that start an agent, and those of the journal.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $reason = __('agents.prompts.starts_off');

        return [
            ToolRuleData::deny(ToolConditionData::ofTypes(ToolType::Agent), $reason),
            ...ToolRuleData::denyJournalTools($this->tools->namesWith(StartsAgent::class), $reason),
        ];
    }

    /**
     * Leaves once the user lets the agent start agents again.
     *
     * @param  AgentAbilitiesSwitched  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentAbilitiesSwitched(AgentAbilitiesSwitched $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->isAllowedAgain = $event->startsAgents;
        }

        return [];
    }
}
