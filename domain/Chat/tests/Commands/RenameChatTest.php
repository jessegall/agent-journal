<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\Commands\RenameChat\RenameChatCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(RenameChatCommand::class)]
final class RenameChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['inboxes', 'inbox_members'];

    public function test_it_renames_the_chat_and_keeps_its_agents_name(): void
    {
        $agent = $this->journal->owner()->createAgent('Agent 1');
        $inbox = $this->journal->asOwner(new StartChatCommand([
            $this->journal->actorCalled('Owner'),
            $this->journal->actorCalled('Agent 1'),
        ], 'Chat 1'))->get()->id;

        $title = 'Morning reports';
        $this->journal->asOwner(new RenameChatCommand($inbox, $title));

        $this->assertSame($title, InboxResolver::one($inbox)->resolve()->label);
        $this->assertSame($agent->id, $this->journal->agentCalled('Agent 1')->id);
    }
}
