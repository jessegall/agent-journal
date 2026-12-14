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
use Domain\Core\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;

#[Tests(DeleteMessageTool::class)]
final class DeleteMessageToolTest extends EngineTestCase
{
    public function test_the_message_goes(): void
    {
        [$inbox, $message] = $this->messageBy($this->actor());

        JournalServer::tool(DeleteMessageTool::class, [
            'inbox' => $inbox->id,
            'message' => $message->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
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
