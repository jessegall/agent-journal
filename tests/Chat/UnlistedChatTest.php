<?php

declare(strict_types=1);

namespace Tests\Chat;

use Acme\TestLibrary\Loans\LoansDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ChangeInboxListing\ChangeInboxListingCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\InboxListingData;
use Domain\Core\Inboxes\Enums\InboxListing;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\TasksDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeInboxListingCommand::class)]
final class UnlistedChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_unlisted_chat_is_not_on_the_page_of_chats(): void
    {
        $viewer = $this->actor();
        $listed = $this->openInbox('Garden', [$viewer]);
        $kept = $this->openInbox('Supervisor', [$viewer]);

        $this->unlist($kept->id);
        $this->assertShowsOnly(route('chats.index'), $listed->id, $kept->id);
    }

    public function test_an_unlisted_chat_is_not_on_the_page_of_inboxes(): void
    {
        $viewer = $this->actor();
        $listed = $this->openInbox('Garden', [$viewer]);
        $kept = $this->openInbox('Supervisor', [$viewer]);

        $this->unlist($kept->id);
        $this->assertShowsOnly(route('inboxes.index'), $listed->id, $kept->id);
    }

    public function test_an_unlisted_chat_has_no_tab_and_is_not_counted_and_still_opens_at_its_address(): void
    {
        $viewer = $this->actor();
        $agent = $this->agentActor();
        $listed = $this->openInbox('Garden', [$viewer, $agent]);
        $kept = $this->openInbox('Supervisor', [$viewer, $agent]);

        $this->unlist($kept->id);
        $this->assertShowsOnly("/chats/{$listed->id}", $listed->id, $kept->id);

        $this->get("/chats/{$listed->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('chatSwitcher', fn (AssertableInertia $reload) => $reload
                ->where('chatSwitcher.chatCount', 1)));

        $this->get("/chats/{$kept->id}")->assertOk();
    }

    public function test_the_chats_of_an_extension_that_does_not_run_stand_in_the_lists(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Loans', [$viewer]);
        $data = InboxListingData::new(LoansDomain::class, InboxListing::Unlisted);

        $this->dispatch(new ChangeInboxListingCommand($chat->id, $data));

        $filters = InboxFilters::chatsVisibleTo($viewer)->only($chat->id);

        $this->assertTrue($this->domain(InboxesApi::class)->findFirst($filters)->isDefined());
    }

    /**
     * Takes the chat out of the lists as an extension whose domain runs.
     */
    private function unlist(string $inboxId): void
    {
        $data = InboxListingData::new(TasksDomain::class, InboxListing::Unlisted);

        $this->dispatch(new ChangeInboxListingCommand($inboxId, $data));
    }

    /**
     * Asserts that the page at the address holds the one chat and nowhere the other.
     */
    private function assertShowsOnly(string $address, string $shownId, string $leftOutId): void
    {
        $props = json_encode($this->get($address)->assertOk()->inertiaProps(), JSON_THROW_ON_ERROR);

        $this->assertStringContainsString($shownId, $props, $address);
        $this->assertStringNotContainsString($leftOutId, $props, $address);
    }
}
