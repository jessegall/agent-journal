<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Exceptions\StartRefused;
use App\Deprecated\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\RecordTurnThinking\RecordTurnThinkingCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\TurnThinkingStatus;
use Domain\Chat\ChatDomain;
use Domain\Chat\Enums\AgentLogLineType;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Support\ChatAgentCatalogue;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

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
                ->where('conversation.selectedInboxId', $inbox->id)
                ->where('conversation.selectedAgentId', $this->journal->agentCalled('Agent 2')->id)
                ->where('unreadCount', 0)
                ->has('members.participants', 2)
                ->missing('chat')
                ->where('panel', null)
                ->etc());
    }

    public function test_each_part_of_the_chat_reloads_alone(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('debugLines')
                ->reloadOnly('conversation', fn (AssertableInertia $reload) => $reload
                    ->where('conversation.selectedInboxId', $inbox->id)
                    ->missingAll(['members', 'unreadCount', 'runningCommand', 'debugLines'])
                    ->etc())
                ->reloadOnly('members', fn (AssertableInertia $reload) => $reload
                    ->has('members.participants', 2)
                    ->where('members.capabilities.canLeave', true)
                    ->missingAll(['conversation', 'unreadCount', 'debugLines'])
                    ->etc())
                ->reloadOnly('unreadCount', fn (AssertableInertia $reload) => $reload
                    ->where('unreadCount', 0)
                    ->missingAll(['conversation', 'members', 'debugLines'])
                    ->etc())
                ->reloadOnly('runningCommand', fn (AssertableInertia $reload) => $reload
                    ->where('runningCommand', null)
                    ->missingAll(['conversation', 'members', 'unreadCount', 'debugLines'])
                    ->etc())
                ->reloadOnly('debugLines', fn (AssertableInertia $reload) => $reload
                    ->has('debugLines', 0)
                    ->missingAll(['conversation', 'members', 'unreadCount'])
                    ->etc()));
    }

    public function test_the_unread_count_reads_no_history_and_no_session(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $connection = DB::connection();
        $connection->enableQueryLog();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->tap(fn () => $connection->flushQueryLog())
                ->reloadOnly('unreadCount', function (AssertableInertia $reload) use ($connection): void {
                    $this->assertSame([], self::readsOf($connection, 'chat_messages'));
                    $this->assertSame([], self::readsOf($connection, 'agent_sessions'));
                    $this->assertSame([], self::readsOf($connection, 'agents'));
                    $reload->where('unreadCount', 0)->etc();
                })->etc());
    }

    /**
     * The select queries the connection ran that hold the text.
     *
     * @return list<string>
     */
    private static function readsOf(Connection $connection, string $text): array
    {
        $queries = array_column($connection->getQueryLog(), 'query');
        $reads = array_filter($queries, static fn (string $query) => str_starts_with(strtolower($query), 'select'));

        return array_values(array_filter($reads, static fn (string $query) => str_contains($query, $text)));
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
            ->reload(fn (AssertableInertia $partial) => $partial
                ->missing($beside['history'])
                ->missing($main['history'])
                ->etc(), only: $beside['history'])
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

    public function test_the_chat_offers_the_account_wizard_while_no_account_is_signed_in(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.show', ['chat' => $inbox->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->where('conversation.addAccountAddress', route('accounts.new', [], false))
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
                ->missing('conversation.addAccountAddress')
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
                ->missing('debugLines')
                ->where('conversation.selectedAgents.0.status.label', ChatAgentCatalogue::RECOVERY_LABEL)
                ->where('conversation.selectedAgents.0.status.reason', $failure->reason)
                ->reloadOnly('debugLines', fn (AssertableInertia $diagnostics) => $diagnostics
                    ->where('debugLines.0.type', AgentLogLineType::TurnFailed->value)
                    ->where('debugLines.0.detail', $failure->category->label())
                    ->where('debugLines.0.reason', $failure->reason)
                    ->etc())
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
