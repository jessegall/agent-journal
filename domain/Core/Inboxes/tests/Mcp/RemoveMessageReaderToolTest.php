<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;

#[Tests(RemoveMessageReaderTool::class)]
final class RemoveMessageReaderToolTest extends EngineTestCase
{
    public function test_a_read_message_becomes_unread(): void
    {
        $actor = $this->actor();
        [$inbox, $message] = $this->messageBy($actor);

        $this->domain(InboxesApi::class)->read($inbox->id);

        JournalServer::tool(RemoveMessageReaderTool::class, [
            'inbox' => $inbox->id,
            'message' => $message->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseCount('message_readers', 0);
    }

    /**
     * @param  Actor  $creator
     * @param  Actor  ...$others
     * @return InboxResource
     */
    private function inboxWith(Actor $creator, Actor ...$others): InboxResource
    {
        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $creator,
            ...$others,
        ]);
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
