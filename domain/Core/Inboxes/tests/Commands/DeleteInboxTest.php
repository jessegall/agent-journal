<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Http\Live\LiveGroup;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteInboxCommand::class)]
final class DeleteInboxTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_inbox_goes_with_its_members_and_messages(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);

        $this->domain(InboxesApi::class)->send($inbox->id, 'Hello');
        $this->recordEvents();

        $this->dispatch(new DeleteInboxCommand($inbox->id));

        $this->assertDatabaseCount('inboxes', 0);
        $this->assertDatabaseCount('inbox_members', 0);
        $this->assertDatabaseCount('messages', 0);

        $this->assertRaised(
            InboxDeleted::class,
            static fn (InboxDeleted $event): bool => $event->memberActorIds === [$writer->actorId()]
                && in_array("InboxEvent@actor:{$writer->actorId()}", LiveGroup::broadcastNamesOf($event), true),
        );
    }
}
