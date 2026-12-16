<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\IndexMessagesTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(IndexMessagesTool::class)]
final class IndexMessagesToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_messages_you_have_not_read_come_first_a_page_at_a_time(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $inbox = $this->inboxWith($viewer, $writer);
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($writer, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Waiting'])));

        $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Mine']));

        JournalServer::tool(IndexMessagesTool::class, ['inbox' => $inbox->id, 'page_size' => 1])
            ->assertSee(['"body":"Waiting"', '"total":2'])
            ->assertDontSee('"body":"Mine"');

        JournalServer::tool(IndexMessagesTool::class, ['inbox' => $inbox->id, 'filter' => 'replies'])
            ->assertSee('"total":0');
    }

    public function test_the_messages_of_an_inbox_you_are_not_a_member_of_are_listed(): void
    {
        $this->actor();

        $writer = $this->newActor();
        $inbox = $this->inboxWith($writer);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, CreateMessageData::from(['body' => 'Open'])));

        JournalServer::tool(IndexMessagesTool::class, ['inbox' => $inbox->id])->assertSee('"body":"Open"');
    }
}
