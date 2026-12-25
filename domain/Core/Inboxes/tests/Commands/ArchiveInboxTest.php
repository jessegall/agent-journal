<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ArchiveInboxCommand::class)]
final class ArchiveInboxTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_an_archived_inbox_leaves_the_active_and_the_open_ones(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$actor]);
        $filters = InboxFilters::forActor($actor);

        $this->recordEvents();

        $archived = $this->dispatch(new ArchiveInboxCommand($inbox->id));

        $this->assertTrue($archived->isArchived);

        $this->assertFalse(
            $inboxes->findMany($filters->matching(ArchiveFilter::Active)->only($inbox->id))->isNotEmpty(),
        );

        $this->assertTrue(
            $inboxes->findMany($filters->matching(ArchiveFilter::Archived)->only($inbox->id))->isNotEmpty(),
        );

        $this->assertFalse($inboxes->findMany(InboxFilters::shownTo($actor)->only($inbox->id))->isNotEmpty());
        $this->assertRaised(InboxArchived::class);
    }
}
