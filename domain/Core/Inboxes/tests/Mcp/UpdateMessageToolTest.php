<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(UpdateMessageTool::class)]
final class UpdateMessageToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_writer_changes_the_text(): void
    {
        [$inbox, $message] = $this->messageBy($this->actor());

        JournalServer::tool(UpdateMessageTool::class, [
            'inbox' => $inbox->id,
            'message' => $message->id,
            'body' => 'Changed',
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('messages', ['id' => $message->id, 'body' => 'Changed']);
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
