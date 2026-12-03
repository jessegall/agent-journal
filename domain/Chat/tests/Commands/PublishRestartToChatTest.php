<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\AgentRestart;
use Domain\Chat\Commands\PublishRestartToChat\PublishRestartToChatCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A restart docks in the chat of whoever asked it with the agent, with one chat mark, both reading the restart's card.
 */
#[TestsCommand(PublishRestartToChatCommand::class)]
final class PublishRestartToChatTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['dock_placements', 'chat_messages', 'agent_restarts', 'agent_stacks', 'shell_receipts'];

    public function test_the_restart_docks_with_one_chat_mark(): void
    {
        $this->journal->owner()->agent('Builder');
        $agent = $this->journal->agentCalled('Builder');
        $restartId = $this->journal->asOwner(new RestartAgentCommand($agent->id, [RestartSetting::Model]));
        $members = [$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')];
        $chat = $this->journal->run(new StartChatCommand($members));

        $this->journal->asOwner(new PublishRestartToChatCommand($restartId));

        $docked = DockPlacement::query()->where('inbox_id', $chat)->where('dockable_id', $restartId)->sole();
        $mark = ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $restartId)->sole();
        $this->assertSame(AgentRestart::linkType(), $docked->dockable_type);
        $this->assertSame(ChatMessageType::Event, $mark->type);
    }
}
