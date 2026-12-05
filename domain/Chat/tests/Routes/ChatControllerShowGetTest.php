<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Pages\ChildPages\ChildPageVisit;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a chat on its own page, by its inbox.
 */
#[TestsRoute('GET', 'chat.show')]
final class ChatControllerShowGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_reads_the_chat_its_address_names(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');

        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->where('chat.selectedInboxId', $inbox->id)
                ->where('chat.selectedAgentId', $this->journal->agentCalled('Agent 2')->id)
                ->where('chat.conversation.inboxId', $inbox->id)
                ->where('chat.conversation.agentId', $this->journal->agentCalled('Agent 2')->id)
                ->where('panel', null)
                ->etc());
    }

    public function test_a_visit_from_another_chat_with_the_child_page_placeholder_gets_the_whole_page(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $placeholder = ChildPageVisit::PROPERTIES_PLACEHOLDER.':/chats/01JCHATS00000000000000002';

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->reload(
                fn (AssertableInertia $whole) => $whole->where('chat.selectedInboxId', $inbox->id)->etc(),
                only: $placeholder,
            ));
    }

    public function test_the_chat_offers_the_account_wizard_while_no_account_is_signed_in(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->where('chat.addAccountAddress', route('accounts.new', [], false))
                ->etc());
    }

    public function test_the_chat_offers_no_account_wizard_once_an_account_is_signed_in(): void
    {
        $this->journal->owner()->installProfiles()->account('Work')->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->missing('chat.addAccountAddress')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')->pairChatOf('Owner', 'Agent 2');

        return RouteCall::as(Caller::User)->parameters(['chat' => $inbox->id]);
    }
}
