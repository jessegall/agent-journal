<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxListing\ChangeInboxListingCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\InboxListingData;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Enums\InboxListing;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeInboxListingCommand::class)]
final class ChangeInboxListingTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_unlisted_chat_leaves_the_lists_and_search_and_comes_back(): void
    {
        $viewer = $this->actor();
        $inbox = $this->openInbox('Lamps', [$viewer]);
        $inboxes = $this->domain(InboxesApi::class);
        $shown = InboxFilters::shownTo($viewer)->only($inbox->id);
        $visible = InboxFilters::chatsVisibleTo($viewer)->only($inbox->id);
        $search = new SearchQuery('Lamps', 20, viewer: new Some($viewer));

        $this->assertCount(1, $this->app->make(Search::class)->find($search));

        $this->change($inbox->id, InboxListing::Unlisted);

        $this->assertFalse($inboxes->findFirst($shown)->isDefined());
        $this->assertFalse($inboxes->findFirst($visible)->isDefined());
        $this->assertFalse($inboxes->exists(InboxFilters::forActor($viewer)->listed()->only($inbox->id)));
        $this->assertSame([], $this->app->make(Search::class)->find($search));

        $this->change($inbox->id, InboxListing::Listed);

        $this->assertTrue($inboxes->findFirst($shown)->isDefined());
        $this->assertTrue($inboxes->findFirst($visible)->isDefined());
    }

    public function test_a_user_cannot_archive_rename_or_delete_an_unlisted_chat_and_is_not_offered_it(): void
    {
        $viewer = $this->actor();
        $inbox = $this->openInbox('Lamps', [$viewer]);

        $this->change($inbox->id, InboxListing::Unlisted);

        $rename = new RenameInboxCommand($inbox->id, RenameInboxData::new('Bulbs'));

        $this->assertThrows(fn (): mixed => $this->dispatch(new ArchiveInboxCommand($inbox->id)), InboxRefused::class);
        $this->assertThrows(fn (): mixed => $this->dispatch(new DeleteInboxCommand($inbox->id)), InboxRefused::class);
        $this->assertThrows(fn (): mixed => $this->dispatch($rename), InboxRefused::class);

        $actions = Inbox::query()->findOrFail($inbox->id)->recordActions();

        $this->assertSame([], $actions->actions);
        $this->assertFalse($actions->delete->isDefined());
    }

    public function test_an_agent_may_still_archive_an_unlisted_chat(): void
    {
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Lamps', [$agent]);

        $this->change($inbox->id, InboxListing::Unlisted);
        $archived = $this->asActor($agent, fn () => $this->dispatch(new ArchiveInboxCommand($inbox->id)));

        $this->assertTrue($archived->isArchived);
    }

    public function test_another_extension_cannot_change_the_chat_nor_take_one_that_has_messages(): void
    {
        $viewer = $this->actor();
        $own = $this->openInbox('Own', [$viewer]);
        $written = $this->openInbox('Written', [$viewer]);
        $other = InboxListingData::new(AgentsDomain::class, InboxListing::Listed);

        $this->change($own->id, InboxListing::Unlisted);
        $this->domain(InboxesApi::class)->send($written->id, 'Hello.');

        foreach ([$own, $written] as $inbox) {
            $command = new ChangeInboxListingCommand($inbox->id, $other);

            $this->assertThrows(fn (): mixed => $this->dispatch($command), InboxRefused::class);
        }
    }

    /**
     * Changes the listing of the chat as the extension that owns the inboxes.
     */
    private function change(string $inboxId, InboxListing $listing): void
    {
        $data = InboxListingData::new(InboxesDomain::class, $listing);

        $this->dispatch(new ChangeInboxListingCommand($inboxId, $data));
    }
}
