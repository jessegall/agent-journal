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
use Override;

/**
 * Holds the tools of an agent that starts or lost its context until it read its overview.
 */
#[State(AgentActorType::class, 'agents.read_overview', uniqueBy: new Some([]))]
final class ReadOverviewState extends ActorState
{
    /**
     * The tool of the memories, which an agent started before the journal had an overview uses in its place.
     */
    private const string MEMORIES_TOOL = 'memories_index';

    /**
     * Whether the agent read the overview.
     */
    public bool $isRead = false;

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

        return [StateResponse::deny(__('agents.prompts.read_overview_first', ['tool' => ReadOverviewTool::NAME]))];
    }

    /**
     * Lets the agent go on once it read the overview.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): array
    {
        $this->isRead = $call->toolName->filter(self::showsOverview(...))->isDefined();

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the tool gives the agent its memories back.
     */
    private static function showsOverview(string $toolName): bool
    {
        return JournalTool::isNamed($toolName)
            && in_array(JournalTool::nameOf($toolName), [ReadOverviewTool::NAME, self::MEMORIES_TOOL], true);
    }
}
