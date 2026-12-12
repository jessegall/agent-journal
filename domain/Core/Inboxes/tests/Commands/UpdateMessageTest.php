<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\Exceptions\MessageRefused;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(UpdateMessageCommand::class)]
final class UpdateMessageTest extends EngineTestCase
{
    public function test_the_writer_changes_the_body(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesStore::class)->createMessage($writer, $inbox->id, CreateMessageData::from(['body' => 'Draft']));
        $this->recordEvents();

        $this->dispatch(new UpdateMessageCommand($writer->getKey(), $inbox->id, $message->id, UpdateMessageData::from(['body' => 'Final'])));

        $this->assertDatabaseHas('messages', ['id' => $message->id, 'body' => 'Final']);
        $this->assertRaised(MessageUpdated::class);
    }

    public function test_another_actor_is_refused(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesStore::class)->createMessage($writer, $inbox->id, CreateMessageData::from(['body' => 'Mine']));
        $command = new UpdateMessageCommand($this->newActor()->getKey(), $inbox->id, $message->id, UpdateMessageData::from(['body' => 'Theirs']));

        $this->assertThrows(fn () => $this->dispatch($command), MessageRefused::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), $members);
    }
}
