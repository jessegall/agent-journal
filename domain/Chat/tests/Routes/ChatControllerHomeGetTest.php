<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Inboxes\Models\Inbox;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Controllers\ChatController;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The chat home opens the owner's newest chat by its inbox; with no chat at all it shows the chat page with none, where
 * a new chat starts, and opens no chat of its own.
 */
#[TestsRoute('GET', 'chat.home')]
final class ChatControllerHomeGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_home_opens_the_newest_chat_by_its_inbox(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent')->idleAgent('Agent 3', 'agent');

        $chats = $this->journal->fixtures(ChatFixtures::class)
            ->pairChatBetween('Owner', 'Agent 2')
            ->pairChatBetween('Owner', 'Agent 3');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.home'))
            ->assertRedirect(route('chat.conversation', ['conversation' => $chats->pairChatOf('Owner', 'Agent 3')->id]));
    }

    public function test_with_no_chat_the_home_shows_none_and_opens_none(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');

        $inboxes = Inbox::query()->count();
        $this->actingAs($this->journal->ownerUser())->get(route('chat.home'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->missing('chat.conversation')
                ->missing('chat.selectedInboxId')
                ->where('chat.chats', [])
                ->etc(),
        );

        $this->assertSame($inboxes, Inbox::query()->count());
    }

    public function test_the_home_offers_the_account_wizard_while_no_account_is_signed_in(): void
    {
        $this->journal->owner();

        $this->actingAs($this->journal->ownerUser())->get(route('chat.home'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->where('chat.addAccountAddress', route('accounts.accounts', ['add' => '1'], false))
                ->etc(),
        );
    }

    public function test_the_home_offers_no_account_wizard_once_an_account_is_signed_in(): void
    {
        $this->journal->owner()->account('Work');

        $this->actingAs($this->journal->ownerUser())->get(route('chat.home'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->missing('chat.addAccountAddress')
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
