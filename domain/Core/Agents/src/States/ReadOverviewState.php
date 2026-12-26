<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Overview\OverviewLineWriter;
use Override;

/**
 * Holds the tools of an agent that starts or lost its context until it read its overview.
 */
#[State(AgentActorType::class, 'agents.read_overview', uniqueBy: new Some([]))]
final class ReadOverviewState extends ActorState
{
    /**
     * Whether the agent read the overview.
     */
    public bool $isRead = false;

    public function __construct(private readonly OverviewLineWriter $overviewLines) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        $this->isRead = false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isRead;
    }

    // ----------[ Hooks ]----------

    /**
     * Refuses a tool that changes or runs something while the overview was not read.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): array
    {
        if ($call->toolType->isAlwaysAllowed()) {
            return [];
        }

        return [StateResponse::deny($this->overviewLines->refusalFor($this->actorId))];
    }

    /**
     * Lets the agent go on once it read the overview; a call that failed gave it none.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): array
    {
        $this->isRead = ! $call->isFailedTool && $call->toolName->filter(self::showsOverview(...))->isDefined();

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the tool is the one that gives the agent its overview.
     */
    private static function showsOverview(string $toolName): bool
    {
        return JournalTool::isNamed($toolName) && JournalTool::nameOf($toolName) === ReadOverviewTool::NAME;
    }
}
