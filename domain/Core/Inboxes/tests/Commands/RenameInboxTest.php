<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Events\InboxRenamed;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[CommandTest(RenameInboxCommand::class)]
final class RenameInboxTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_label_changes(): void
    {
        $inbox = $this->inboxWith();

        $this->recordEvents();

        $this->dispatch(new RenameInboxCommand($inbox->id, RenameInboxData::new('Renamed')));

        $this->assertDatabaseHas('inboxes', [
            'id' => $inbox->id,
            'label' => 'Renamed',
        ]);

        $this->assertRaised(InboxRenamed::class);
    }
}
