<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxUnarchived;
use Domain\Core\Inboxes\InboxFilters;

#[CommandTest(UnarchiveInboxCommand::class)]
final class UnarchiveInboxTest extends EngineTestCase
{
    public function test_an_inbox_out_of_the_archive_is_active_and_open_again(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$actor]);

        $inboxes->archive($inbox->id);

        $this->recordEvents();

        $active = $this->dispatch(new UnarchiveInboxCommand($inbox->id));

        $this->assertFalse($active->isArchived);
        $this->assertTrue($inboxes->exists($inbox->id, InboxFilters::shownTo($actor)));
        $this->assertRaised(InboxUnarchived::class);
    }
}
