<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Processes\Models\ProcessRun;
use Domain\Chat\Commands\PublishRunToChat\PublishRunToChatCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A run an agent started docks in the agent's own chat together with one chat mark that reads it.
 */
#[TestsCommand(PublishRunToChatCommand::class)]
final class PublishRunToChatTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['dock_placements', 'chat_messages', 'process_runs', 'agent_stacks', 'shell_receipts'];

    public function test_the_run_docks_in_the_agents_chat_with_one_chat_mark(): void
    {
        $this->journal->owner()->agent('Builder');
        $members = [$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')];
        $chat = $this->journal->run(new StartChatCommand($members));
        $run = $this->journal->actAs('Builder')->createProcessRun('Build', 'cat composer.json');

        $this->journal->runAs('Builder', new PublishRunToChatCommand($run->id));

        $docked = DockPlacement::query()->where('inbox_id', $chat)->where('dockable_id', $run->id)->sole();
        $mark = ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $run->id)->sole();
        $this->assertSame(ProcessRun::linkType(), $docked->dockable_type);
        $this->assertSame(ChatMessageType::Event, $mark->type);
    }
}
