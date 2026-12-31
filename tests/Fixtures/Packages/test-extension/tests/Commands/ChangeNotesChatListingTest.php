<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Commands;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxListing;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Commands\ChangeNotesChatListing\ChangeNotesChatListingCommand;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeNotesChatListingCommand::class)]
final class ChangeNotesChatListingTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_chat_about_the_notes_leaves_the_lists_and_comes_back(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Notes', [$viewer]);
        $filters = InboxFilters::shownTo($viewer)->only($chat->id);
        $inboxes = $this->domain(InboxesApi::class);

        $this->dispatch(new ChangeNotesChatListingCommand($chat->id, InboxListing::Unlisted));

        $this->assertFalse($inboxes->findFirst($filters)->isDefined());

        $this->dispatch(new ChangeNotesChatListingCommand($chat->id, InboxListing::Listed));

        $this->assertTrue($inboxes->findFirst($filters)->isDefined());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
