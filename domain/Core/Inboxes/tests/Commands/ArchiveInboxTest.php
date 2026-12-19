<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\InboxFilters;

#[CommandTest(ArchiveInboxCommand::class)]
final class ArchiveInboxTest extends EngineTestCase
{
    public function test_an_archived_inbox_leaves_the_active_and_the_open_ones(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$actor]);
        $filters = InboxFilters::forActor($actor);

        $this->recordEvents();

        $archived = $this->dispatch(new ArchiveInboxCommand($inbox->id));

        $this->assertTrue($archived->isArchived);
        $this->assertFalse($inboxes->exists($inbox->id, $filters->matching(ArchiveFilter::Active)));
        $this->assertTrue($inboxes->exists($inbox->id, $filters->matching(ArchiveFilter::Archived)));
        $this->assertFalse($inboxes->exists($inbox->id, InboxFilters::shownTo($actor)));
        $this->assertRaised(InboxArchived::class);
    }
}
