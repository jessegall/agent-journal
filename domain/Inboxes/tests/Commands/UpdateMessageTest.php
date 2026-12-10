<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Data\UpdateMessageData;
use Domain\Inboxes\Events\MessageUpdated;
use Domain\Inboxes\Exceptions\MessageRefused;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(UpdateMessageCommand::class)]
final class UpdateMessageTest extends EngineTestCase
{
    public function test_the_writer_changes_the_body(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesDomain::class)->createMessage($writer, $inbox->id, new CreateMessageData('Draft'));
        $this->recordEvents();

        $this->dispatch(new UpdateMessageCommand($writer->getKey(), $inbox->id, $message->id, new UpdateMessageData('Final')));

        $this->assertDatabaseHas('messages', ['id' => $message->id, 'body' => 'Final']);
        $this->assertRaised(MessageUpdated::class);
    }

    public function test_another_actor_is_refused(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $message = $this->domain(InboxesDomain::class)->createMessage($writer, $inbox->id, new CreateMessageData('Mine'));
        $command = new UpdateMessageCommand(KeyedActor::fresh()->getKey(), $inbox->id, $message->id, new UpdateMessageData('Theirs'));

        $this->assertThrows(fn () => $this->dispatch($command), MessageRefused::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
