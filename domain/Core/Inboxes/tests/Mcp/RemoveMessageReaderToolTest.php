<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(RemoveMessageReaderTool::class)]
final class RemoveMessageReaderToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_read_message_becomes_unread(): void
    {
        $actor = $this->actor();
        [$inbox, $message] = $this->messageBy($actor);

        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->read($inbox->id, $inboxes->unreadMessageIdsOf($inbox->id, $actor));

        JournalServer::tool(RemoveMessageReaderTool::class, [
            'inbox' => $inbox->id,
            'message' => $message->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseCount('message_readers', 0);
    }

    /**
     * @param  Actor  $writer
     * @return array{InboxResource, MessageResource}
     */
    private function messageBy(Actor $writer): array
    {
        $inbox = $this->inboxWith($writer);
        $message = $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello'])));

        return [
            $inbox,
            $message,
        ];
    }
}
