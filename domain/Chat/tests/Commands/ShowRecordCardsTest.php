<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Commands\ShowRecordCards\ShowRecordCardsCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowRecordCardsCommand::class)]
final class ShowRecordCardsTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsInbox;

    public function test_a_card_is_sent_again_only_once_it_stands_above_the_newest_entries(): void
    {
        $inboxId = $this->dockChat();
        $record = RecordReference::fromText($this->bookmarkRecord());

        $marked = new MarkAndDockRecordCommand($inboxId, new ImmediateDockable($record));

        // Another member marks it, as the card is not sent to whoever wrote its mark.
        $this->asActor($this->newActor(), fn () => $this->dispatch($marked));

        Event::fake([ChatStepShown::class]);

        $this->dispatch(new ShowRecordCardsCommand($record->toText()));

        Event::assertNotDispatched(ChatStepShown::class);

        for ($line = 0; $line < ChatEntryPager::PAGE_SIZE; $line++) {
            $this->domain(InboxesApi::class)->send($inboxId, "Line {$line}");
        }

        $this->dispatch(new ShowRecordCardsCommand($record->toText()));

        Event::assertDispatched(
            ChatStepShown::class,
            static fn (ChatStepShown $shown): bool => $shown->inboxId === $inboxId,
        );
    }
}
