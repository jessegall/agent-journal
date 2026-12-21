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
 * Keeps the subagents of an agent's own program from starting chats: only the agent itself does.
 */
#[State(AgentActorType::class, 'chat.root', isRoot: true)]
final class ChatRootState extends ActorState
{
    /**
     * Refuses a subagent the tool that starts a chat.
     *
     * @param  HookCall  $call
     * @return Generator<int, StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        $tool = $call->toolName->filter(JournalTool::isNamed(...))->map(JournalTool::nameOf(...));

        if ($call->isSubagentTool() && $tool->select(StartChatTool::NAME)->isDefined()) {
            yield StateResponse::deny(__('chat.prompts.subagent_starts_no_chat'));
        }
    }
}
