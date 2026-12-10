<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Inboxes\Resources\InboxResource;
use Domain\Inboxes\Resources\MessageResource;

#[Tests(RemoveMessageReaderTool::class)]
final class RemoveMessageReaderToolTest extends EngineTestCase
{
    public function test_a_read_message_becomes_unread(): void
    {
        $actor = $this->actor();
        [$inbox, $message] = $this->messageBy($actor);
        $this->domain(InboxesDomain::class)->readMessage($actor, $inbox->id, $message->id);

        JournalServer::tool(RemoveMessageReaderTool::class, ['inbox' => $inbox->id, 'message' => $message->id])->assertHasNoErrors();

        $this->assertDatabaseCount('message_readers', 0);
    }

    private function inboxWith(Actor $creator, Actor ...$others): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($creator, new CreateInboxData('Team'), [$creator, ...$others]);
    }

    /**
     * @return array{InboxResource, MessageResource}
     */
    private function messageBy(Actor $writer): array
    {
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesDomain::class)->createMessage($writer, $inbox->id, new CreateMessageData('Hello'));

        return [$inbox, $message];
    }
}
