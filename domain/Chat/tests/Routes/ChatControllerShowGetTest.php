<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Exceptions\StartRefused;
use App\Http\ChildPages\ChildPageVisit;
use App\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Sessions\Commands\RecordTurnThinking\RecordTurnThinkingCommand;
use App\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Sessions\Data\TurnFailure;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnThinkingStatus;
use Domain\Chat\ChatDomain;
use Domain\Chat\Enums\AgentLogLineType;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Support\ChatAgentCatalogue;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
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

        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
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

    public function test_the_host_admits_distinct_history_props_for_two_occurrences(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $address = route('chat.show', [
            'chat' => $inbox->id,
            'registration' => 2,
            'slots' => [['slot' => 'main'], ['slot' => 'beside']],
        ]);

        $response = $this->actingAs($this->journal->ownerUser())->get($address);
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chatScrollScopes.registration', 2)
            ->has('chatScrollScopes.scopes', 2)
            ->where('chatScrollScopes.scopes.0.inboxId', $inbox->id)
            ->where('chatScrollScopes.scopes.1.inboxId', $inbox->id)
            ->etc());

        $main = $response->inertiaProps('chatScrollScopes.scopes.0');
        $beside = $response->inertiaProps('chatScrollScopes.scopes.1');
        $this->assertNotSame($main['history'], $beside['history']);
        $this->assertNotSame($main['before'], $beside['before']);

        $read = route('chat.show', ['chat' => $inbox->id, 'occurrence' => $main['token']]);
        $this->get($read)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly($main['history'], fn (AssertableInertia $partial) => $partial
                ->where($main['history'].'.status', 'ready')
                ->missing($beside['history'])
                ->etc())
            ->reloadOnly($beside['history'], fn (AssertableInertia $partial) => $partial
                ->where($beside['history'].'.status', 'refused')
                ->missing($main['history'])
                ->etc())
            ->reloadOnly($main['dock'], fn (AssertableInertia $dock) => $dock
                ->where($main['dock'].'.status', 'ready')
                ->has($main['dock'].'.cards', 0)
                ->missing($beside['dock'])
                ->etc()));

        $damaged = route('chat.show', [
            'chat' => $inbox->id,
            'occurrence' => $main['token'],
            $main['dockAfter'] => 'damaged',
        ]);
        $this->get($damaged)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly($main['dock'], fn (AssertableInertia $dock) => $dock
                ->where($main['dock'].'.status', 'expired')
                ->missing($main['dock'].'.cards')
                ->etc()));
    }

    public function test_a_visit_from_another_chat_with_the_child_page_placeholder_gets_the_whole_page(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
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
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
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
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->missing('chat.addAccountAddress')
                ->etc());
    }

    public function test_the_owner_sees_the_thinking_of_a_turn_that_replies_in_the_chat(): void
    {
        $this->journal->owner()->installProfiles()->agent('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $turnId = $this->thinkIn($inbox->id, 'Agent 2', 'Weighing the train times.');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->has('thinking', 1)
                ->where('thinking.0.turnId', $turnId)
                ->where('thinking.0.agentId', $this->journal->agentCalled('Agent 2')->id)
                ->where('thinking.0.status', TurnThinkingStatus::Active->value)
                ->where('thinking.0.isTruncated', false)
                ->etc());
    }

    public function test_a_turn_the_provider_refused_shows_in_the_log_and_marks_the_agent_for_recovery(): void
    {
        $this->journal->owner()->installProfiles()->agent('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $failure = $this->refuseTurnOf('Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->where('chat.conversation.debugLines.0.type', AgentLogLineType::TurnFailed->value)
                ->where('chat.conversation.debugLines.0.detail', $failure->category->label())
                ->where('chat.conversation.debugLines.0.reason', $failure->reason)
                ->where('chat.selectedAgents.0.status.label', ChatAgentCatalogue::RECOVERY_LABEL)
                ->where('chat.selectedAgents.0.status.reason', $failure->reason)
                ->etc());
    }

    /**
     * Starts a turn of the agent whose provider refuses to open its session; gives the turn's failure.
     */
    private function refuseTurnOf(string $agent): TurnFailure
    {
        $session = $this->journal->sessionOf($agent);
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');
        $failure = StartRefused::providerSessionRefused('no conversation found with session id')->failure();
        $this->journal->asSystem(new FailTurnCommand($session->id, $request->id, $failure), 'turn failure');

        return $failure;
    }

    /**
     * Runs a turn of the agent's kept driver that replies in the inbox and shows this thinking; gives the turn's id.
     */
    private function thinkIn(string $inboxId, string $agent, string $thinking): string
    {
        Queue::fake();
        $session = $this->journal->sessionOf($agent);
        $generation = (string) Str::uuid();
        $request = TurnRequest::forSession($session, 'Think it over.', [], $inboxId);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, $generation));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', $generation));
        $this->journal->asSystem(new BeginDriverTurnCommand($session->id, $request->id, $generation));
        $batch = new RecordTurnThinkingCommand($session->id, $request->id, $generation, 1, $thinking);
        $this->journal->asSystem($batch);

        return $request->id;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $journal->fixtures(
            ChatFixtureBuilder::class,
        )->pairChatBetween('Owner', 'Agent 2')->pairChatOf('Owner', 'Agent 2');

        return RouteCall::as(Caller::User)->parameters(['chat' => $inbox->id]);
    }
}
