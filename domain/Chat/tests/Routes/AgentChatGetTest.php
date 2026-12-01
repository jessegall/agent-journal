<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Models\Inboxes\Inbox;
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
 * The owner opens an agent's chat on its own page: the page reads that agent's conversation alone, never opens a chat,
 * and offers to start one the owner has none of yet.
 */
#[TestsRoute('GET', 'chat.agent-chat')]
final class AgentChatGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_reads_the_chosen_agents_conversation_alone(): void
    {
        $this->pairChatsWith(['Agent 2', 'Agent 3', 'Agent 4']);
        $chosen = $this->journal->agentCalled('Agent 2')->id;
        $chats = Inbox::query()->unnamed()->count();

        $this->actingAs($this->journal->ownerUser())->get(route('chat.agent-chat', ['agent' => $chosen]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->where('chat.selectedAgentId', $chosen)
                ->where('chat.conversation.agentId', $chosen)
                ->etc(),
        );
        $this->assertSame($chats, Inbox::query()->unnamed()->count());
    }

    public function test_an_agent_with_no_chat_yet_opens_none_and_offers_to_start_it(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'main-agent');
        $chosen = $this->journal->agentCalled('Agent 2')->id;

        $this->actingAs($this->journal->ownerUser())->get(route('chat.agent-chat', ['agent' => $chosen]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->where('chat.startChatAgentId', $chosen)
                ->etc(),
        );
        $this->assertSame(0, Inbox::query()->unnamed()->count());
    }

    public function test_the_page_offers_the_account_wizard_while_no_account_is_signed_in(): void
    {
        $this->journal->owner()->idleAgent('Planner', 'main-agent');
        $chosen = $this->journal->agentCalled('Planner')->id;

        $this->actingAs($this->journal->ownerUser())->get(route('chat.agent-chat', ['agent' => $chosen]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->where('chat.addAccountAddress', route('accounts.accounts', ['add' => '1'], false))
                ->etc(),
        );
    }

    public function test_the_page_offers_no_account_wizard_once_an_account_is_signed_in(): void
    {
        $this->journal->owner()->chooseActiveAccounts()->idleAgent('Planner', 'main-agent');
        $chosen = $this->journal->agentCalled('Planner')->id;

        $this->actingAs($this->journal->ownerUser())->get(route('chat.agent-chat', ['agent' => $chosen]))->assertInertia(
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
        $journal->owner()->installProfiles()->idleAgent('Agent 2', 'main-agent');

        return RouteCall::as(Caller::User)->parameters(['agent' => $journal->agentCalled('Agent 2')->id]);
    }

    /**
     * @param  list<string>  $names
     */
    private function pairChatsWith(array $names): void
    {
        $this->journal->owner()->installProfiles();
        $chats = $this->journal->fixtures(ChatFixtures::class);

        foreach ($names as $name) {
            $this->journal->idleAgent($name, 'main-agent');
            $chats->pairChatBetween('Owner', $name);
        }
    }
}
