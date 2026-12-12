<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;
use PhpOption\None;

#[Tests(CreateMessageCommand::class)]
final class CreateMessageTest extends EngineTestCase
{
    public function test_a_member_writes_numbered_messages(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $this->recordEvents();

        $first = $this->dispatch(new CreateMessageCommand($writer->getKey(), $inbox->id, CreateMessageData::from(['body' => 'One']), None::create()));
        $second = $this->dispatch(new CreateMessageCommand($writer->getKey(), $inbox->id, CreateMessageData::from(['body' => 'Two']), None::create()));

        $this->assertSame([1, 2], [$first->number, $second->number]);
        $this->assertSame($writer->getKey(), $second->actorId);
        $this->assertRaised(MessageCreated::class, fn (MessageCreated $event) => $event->number === 2);
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->inboxWith();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateMessageCommand($this->newActor()->getKey(), $inbox->id, CreateMessageData::from(['body' => 'Hi']), None::create())),
            InboxRefused::class,
        );

        $this->assertDatabaseCount('messages', 0);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), $members);
    }
}
