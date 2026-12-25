<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Generator;
use Override;

/**
 * Tells an agent whose copy of the project was removed so with its next prompt, as it works in a new copy then and what
 * it remembers of loose files no longer holds.
 */
#[State(AgentActorType::class, 'agents.lost_copy', uniqueBy: new Some([]))]
final class LostCopyState extends ActorState
{
    /**
     * Whether the agent read it.
     */
    public bool $isTold = false;

    // ----------[ Lifecycle ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isTold;
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the line, and is done once the agent has it.
     *
     * @return Generator<int, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): Generator
    {
        yield new ContextLine(__('agents.prompts.copy_anew'));

        yield new OnDelivery(function (): array {
            $this->isTold = true;

            return [];
        });
    }
}
