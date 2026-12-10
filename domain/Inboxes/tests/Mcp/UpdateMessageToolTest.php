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
use Domain\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Inboxes\Resources\InboxResource;
use Domain\Inboxes\Resources\MessageResource;

#[Tests(UpdateMessageTool::class)]
final class UpdateMessageToolTest extends EngineTestCase
{
    public function test_the_writer_changes_the_text(): void
    {
        [$inbox, $message] = $this->messageBy($this->actor());

        JournalServer::tool(UpdateMessageTool::class, ['inbox' => $inbox->id, 'message' => $message->id, 'body' => 'Changed'])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('messages', ['id' => $message->id, 'body' => 'Changed']);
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
