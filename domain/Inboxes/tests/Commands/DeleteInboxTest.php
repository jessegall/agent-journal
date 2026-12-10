<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Events\InboxDeleted;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(DeleteInboxCommand::class)]
final class DeleteInboxTest extends EngineTestCase
{
    public function test_the_inbox_goes_with_its_members_and_messages(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $this->domain(InboxesDomain::class)->createMessage($writer, $inbox->id, new CreateMessageData('Hello'));
        $this->recordEvents();

        $this->dispatch(new DeleteInboxCommand($writer->getKey(), $inbox->id));

        $this->assertDatabaseCount('inboxes', 0);
        $this->assertDatabaseCount('inbox_members', 0);
        $this->assertDatabaseCount('messages', 0);
        $this->assertRaised(InboxDeleted::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
