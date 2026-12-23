<?php

declare(strict_types=1);

namespace Domain\Chat\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Core\Agents\AgentActorType;
use Generator;

/**
 * Keeps the subagents of an agent's own program from starting chats. One without a run of its own writes no messages
 * either, as they would stand under the name of the agent.
 */
#[State(AgentActorType::class, 'chat.root', isRoot: true)]
final class ChatRootState extends ActorState
{
    /**
     * The tools that write in a chat under the name of whoever uses them.
     */
    private const array TOOLS_THAT_WRITE = [
        'messages_create',
        'messages_update',
        'messages_delete',
        'message_reactions_add',
        'message_reactions_remove',
    ];

    /**
     * Refuses a subagent the tool that starts a chat, and one without a run of its own the tools that write in one.
     *
     * @param  HookCall  $call
     * @return Generator<int, StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        $tool = $call->toolName->filter(JournalTool::isNamed(...))->map(JournalTool::nameOf(...));

        if (! $call->isSubagentTool()) {
            return;
        }

        if ($tool->select(StartChatTool::NAME)->isDefined()) {
            yield StateResponse::deny(__('chat.prompts.subagent_starts_no_chat'));
        }

        if ($call->isToolOfAnother() && $tool->filter(in_array(?, self::TOOLS_THAT_WRITE, true))->isDefined()) {
            yield StateResponse::deny(__('chat.prompts.subagent_writes_no_message'));
        }
    }
}
