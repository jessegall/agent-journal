<?php

declare(strict_types=1);

namespace Domain\Terminals\States;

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
 * Notifies an agent whose terminal started again which monitors ended with the old one, with its first prompt or tool.
 */
#[State(AgentActorType::class, 'terminals.lost_monitors', uniqueBy: new Some([]))]
final class LostMonitorsState extends ActorState
{
    /**
     * A line for each monitor that ended.
     *
     * @var list<string>
     */
    public array $monitors = [];

    /**
     * Whether the agent was shown the line.
     */
    public bool $isTold = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->monitors = array_values(array_unique([...$this->monitors, ...$incoming->monitors]));
            $this->isTold = false;
        }
    }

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
     * Names the monitors with a prompt.
     *
     * @return Generator<int, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): Generator
    {
        yield from $this->tell();
    }

    /**
     * Names the monitors with the answer of a tool.
     *
     * @return Generator<int, ContextLine|OnDelivery>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(): Generator
    {
        yield from $this->tell();
    }

    // ----------[ Internals ]----------

    /**
     * The line with the monitors, which counts as told once the agent is shown it.
     *
     * @return Generator<int, ContextLine|OnDelivery>
     */
    private function tell(): Generator
    {
        $monitors = implode("\n", $this->monitors);

        yield new ContextLine(__('terminals.prompts.lost_monitors', ['monitors' => $monitors]));
        yield new OnDelivery($this->noteTold(...));
    }

    /**
     * Notes that the agent was told.
     *
     * @return list<never>
     */
    private function noteTold(): array
    {
        $this->isTold = true;

        return [];
    }
}
