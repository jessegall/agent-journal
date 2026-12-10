<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\UpdateInboxData;
use Domain\Inboxes\Events\InboxUpdated;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(UpdateInboxCommand::class)]
final class UpdateInboxTest extends EngineTestCase
{
    public function test_the_label_changes(): void
    {
        $inbox = $this->inboxWith();
        $this->recordEvents();

        $this->dispatch(new UpdateInboxCommand($this->actor()->getKey(), $inbox->id, new UpdateInboxData('Renamed')));

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Renamed']);
        $this->assertRaised(InboxUpdated::class);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($this->actor(), new CreateInboxData('Team'), $members);
    }
}
