<?php

declare(strict_types=1);

namespace Domain\Chat\States;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Mcp\Contracts\ToolIndex;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Override;

/**
 * Keeps the subagents of an agent's own program from starting chats. One without a run of its own writes no messages
 * either, as they would stand under the name of the agent.
 */
#[State(AgentActorType::class, 'chat.root', isRoot: true)]
final class ChatRootState extends ActorState implements ToolRuleSource
{
    public function __construct(private readonly ToolIndex $tools) {}

    /**
     * {@inheritDoc}
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if (! $caller->isObserved) {
            return [];
        }

        $rules = ToolRuleData::denyJournalTools(
            [StartChatTool::NAME],
            __('chat.prompts.subagent_starts_no_chat'),
        );

        if ($caller->isActorOfRun) {
            return $rules;
        }

        $writing = $this->tools->namesWith(WritesMessage::class);

        return [...$rules, ...ToolRuleData::denyJournalTools($writing, __('chat.prompts.subagent_writes_no_message'))];
    }
}
