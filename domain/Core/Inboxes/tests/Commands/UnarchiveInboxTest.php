<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Http\Live\LiveGroup;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxUnarchived;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UnarchiveInboxCommand::class)]
final class UnarchiveInboxTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_an_inbox_out_of_the_archive_is_active_and_open_again(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$actor]);

        $this->dispatch(new ArchiveInboxCommand($inbox->id));

        $this->recordEvents();

        $active = $this->dispatch(new UnarchiveInboxCommand($inbox->id));

        $this->assertFalse($active->isArchived);
        $this->assertTrue($inboxes->findMany(InboxFilters::shownTo($actor)->only($inbox->id))->isNotEmpty());

        $this->assertRaised(
            InboxUnarchived::class,
            static fn (InboxUnarchived $event): bool => in_array(
                "InboxEvent@actor:{$actor->actorId()}",
                LiveGroup::broadcastNamesOf($event),
                true,
            ),
        );
    }
}
