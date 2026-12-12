<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxData;
use Domain\Core\Inboxes\Events\InboxUpdated;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(UpdateInboxCommand::class)]
final class UpdateInboxTest extends EngineTestCase
{
    public function test_the_label_changes(): void
    {
        $inbox = $this->inboxWith();
        $this->recordEvents();

        $this->dispatch(new UpdateInboxCommand($inbox->id, UpdateInboxData::from(['label' => 'Renamed'])));

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Renamed']);
        $this->assertRaised(InboxUpdated::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), $members);
    }
}
