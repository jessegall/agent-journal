<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(DeleteInboxCommand::class)]
final class DeleteInboxTest extends EngineTestCase
{
    public function test_the_inbox_goes_with_its_members_and_messages(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $this->domain(InboxesStore::class)->createMessage($writer, $inbox->id, CreateMessageData::from(['body' => 'Hello']));
        $this->recordEvents();

        $this->dispatch(new DeleteInboxCommand($inbox->id));

        $this->assertDatabaseCount('inboxes', 0);
        $this->assertDatabaseCount('inbox_members', 0);
        $this->assertDatabaseCount('messages', 0);
        $this->assertRaised(InboxDeleted::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), $members);
    }
}
