<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Enums\OverviewPart;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Overview\OverviewLineWriter;
use Generator;
use Override;

/**
 * Holds the tools of an agent that starts or lost its context until it read its overview.
 */
#[State(AgentActorType::class, 'agents.read_overview', uniqueBy: new Some([]))]
final class ReadOverviewState extends ActorState implements ToolRuleSource
{
    /**
     * Whether the agent read the overview.
     */
    public bool $isRead = false;

    /**
     * Whether messages came while the agent ran on another program, so it may not end its turn without reading them.
     */
    public bool $isBack = false;

    /**
     * Whether a stop was refused for that already: one is, so an agent that cannot read still ends.
     */
    public bool $isStopRefused = false;

    public function __construct(private readonly OverviewLineWriter $overviewLines) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        $this->isRead = false;
        $this->isStopRefused = false;
        $this->isBack = $this->isBack || ($incoming instanceof self && $incoming->isBack);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isRead;
    }

    /**
     * {@inheritDoc}
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $changing = ToolConditionData::ofTypes(...ToolType::countedTypes());

        return [ToolRuleData::deny($changing, $this->overviewLines->refusalFor($this->actorId))];
    }

    // ----------[ Hooks ]----------

    /**
     * Lets the agent go on once it read the overview; a call that failed or asked for another part gave it none.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        $isOverview = $call->toolName->filter(self::showsOverview(...))->isDefined();
        $isOtherPart = $call->isJournalToolWith(OverviewPart::Journal->value);

        $this->isRead = $isOverview && ! $isOtherPart && ! $call->isFailedTool;

        return [];
    }

    /**
     * Refuses the first stop of an agent back from another program that has not read what came meanwhile.
     *
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(): Generator
    {
        if (! $this->isBack || $this->isStopRefused) {
            return;
        }

        $refusal = StateResponse::deny($this->overviewLines->refusalOfStopFor($this->actorId));

        yield $refusal;
        yield new OnDelivery($this->noteStopRefused(...), new Some($refusal));
    }

    // ----------[ Internals ]----------

    /**
     * Notes that the agent was shown the refusal of its stop.
     *
     * @return list<never>
     */
    private function noteStopRefused(): array
    {
        $this->isStopRefused = true;

        return [];
    }

    /**
     * Whether the tool is the one that gives the agent its overview.
     */
    private static function showsOverview(string $toolName): bool
    {
        return JournalTool::isNamed($toolName) && JournalTool::nameOf($toolName) === ReadOverviewTool::NAME;
    }
}
