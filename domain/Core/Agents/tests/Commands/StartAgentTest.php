<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Closure;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentSetup;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\ObservedInRun;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\UsesUpAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartAgentCommand::class)]
final class StartAgentTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use UsesUpAccounts;

    public function test_a_new_agent_shares_one_inbox_with_its_starter_and_no_program_runs_yet(): void
    {
        $user = $this->actor();
        $started = $this->startOnServer(new Some($this->codexAccount('Work')));
        $inboxId = $started->conversation()->inbox->id;
        $members = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($inboxId))
            ->sole()
            ->memberActorIds();

        $this->assertEqualsCanonicalizing([$user->actorId(), $started->agent->actorId], $members);
        $this->assertSame($user->actorId(), $started->agent->ownerActorId->get());
        $this->assertSame(AppServerDriver::class, $started->agent->driver);
        $this->assertTrue($started->agent->parentId->isEmpty());
        $this->assertFalse($started->mayRunTurn);
        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('driver_runs', 0);
    }

    public function test_without_an_account_it_runs_on_the_newest_one_on_offer(): void
    {
        $this->actor();
        $this->codexAccount('First');
        $newest = $this->codexAccount('Second');

        $this->assertSame($newest, $this->startOnServer()->agent->accountId);
    }

    public function test_a_choice_goes_to_the_other_driver_while_the_preferred_one_has_no_usage_left(): void
    {
        $this->actor();
        $codex = $this->codexAccount('Work');
        $claude = $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->assertSame($codex, $this->startWithOther()->agent->accountId);

        $this->useUp($codex);

        $went = $this->startWithOther()->agent;

        $this->assertSame([$claude, 'sonnet'], [$went->accountId, $went->model->key()]);

        $this->useUp($codex, -1);

        $this->assertSame($codex, $this->startWithOther()->agent->accountId);
    }

    public function test_a_preferred_driver_nobody_connected_leaves_the_other_one(): void
    {
        $this->actor();
        $claude = $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->assertSame($claude, $this->startWithOther()->agent->accountId);
    }

    public function test_with_no_usage_left_anywhere_it_waits_on_the_preferred_driver(): void
    {
        $this->actor();
        $codex = $this->codexAccount('Work');
        $claude = $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->useUp($codex);
        $this->useUp($claude);

        $this->assertSame($codex, $this->startWithOther()->agent->accountId);
    }

    public function test_an_account_with_usage_left_goes_before_a_newer_one_without(): void
    {
        $this->actor();
        $older = $this->codexAccount('First');
        $newer = $this->codexAccount('Second');

        $this->useUp($newer);

        $this->assertSame($older, $this->startWithOther()->agent->accountId);
    }

    public function test_a_provider_nobody_connected_is_refused(): void
    {
        $this->actor();

        $this->assertRefused('agent.without_account', fn () => $this->startOnServer());
    }

    public function test_an_account_the_starter_may_not_use_leaves_no_agent_and_no_inbox(): void
    {
        $this->actor();
        $accountId = $this->codexAccount('Work');
        $this->dispatch(new ShareAccountCommand($accountId, isAllowed: false));
        $user = $this->actor();

        $this->assertThrows(fn () => $this->startOnServer(new Some($accountId)), AccountRefused::class);

        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($user)));
        $this->assertDatabaseCount('agents', 0);
    }

    public function test_an_account_nobody_has_or_of_another_provider_starts_nothing(): void
    {
        $this->actor();

        $claude = $this->heldAccount(new ClaudeAccountProvider(), 'Work');

        foreach (['01ARZ3NDEKTSV4RRFFQ69G5FAV', $claude] as $accountId) {
            $this->assertThrows(fn () => $this->startOnServer(new Some($accountId)));
        }

        $this->assertDatabaseCount('agents', 0);
        $this->assertDatabaseCount('inboxes', 0);
    }

    public function test_only_a_host_registers_what_its_own_program_started_and_nothing_is_handed_over(): void
    {
        $this->actor();

        $host = $this->host();
        $other = $this->host();
        $run = DriverRun::query()->findOrFail($this->runOf($host->actorId, 'codex'));

        $report = NativeSubagentData::from([
            'key' => 'a-native-key',
            'sessionDigest' => 'a-session',
            'occurrence' => 'reviewer-one',
            'sequence' => 1,
            'isStarted' => true,
            'name' => 'Review the routes',
            'model' => null,
        ]);

        $start = new StartAgentCommand(
            new ObservedInRun($host->id, $run, OccurrenceChange::of($report)),
            $report,
        );

        $this->assertThrows(
            fn () => $this->asActor($other->actorId, fn (): StartedAgent => $this->dispatch($start)),
            static fn (AgentRefused $refused): bool => $refused->refusal === 'agent.start_changed',
        );

        $this->assertDatabaseCount('agents', 2);

        $started = $this->asActor($host->actorId, fn (): StartedAgent => $this->dispatch($start));

        $this->assertSame(new CodexAccountProvider()->nativeDriver(), $started->agent->driver);
        $this->assertSame($host->accountId, $started->agent->accountId);
        $this->assertFalse($started->mayRunTurn);
        $this->assertTrue($started->opened->isEmpty() && $started->runId->isEmpty());
        $this->assertDatabaseCount('driver_runs', 1);
        $this->assertDatabaseCount('inboxes', 0);
    }

    public function test_the_login_on_the_users_own_machine_starts_nothing_on_the_server(): void
    {
        $this->actor();
        $local = $this->accountId();

        $this->assertRefused('agent.place_unavailable', fn () => $this->startOnServer(new Some($local)));
    }

    public function test_a_place_no_part_of_the_journal_has_is_refused_and_never_becomes_the_server(): void
    {
        $this->actor();
        $place = new class implements AgentPlace {};
        $data = $this->newAgent(new Some($this->codexAccount('Work')));

        $this->assertRefused('agent.place_unavailable', fn () => $this->dispatch(new StartAgentCommand($place, $data)));
    }

    public function test_a_named_machine_is_refused_by_name_while_no_part_of_the_journal_has_machines(): void
    {
        $this->actor();
        $place = new OnMachine('Studio');
        $data = $this->newAgent(new Some($this->codexAccount('Work')));

        $start = new StartAgentCommand($place, $data);

        $this->assertRefused('agent.machines_unavailable', fn () => $this->dispatch($start));
        $this->assertDatabaseCount('driver_runs', 0);
    }

    public function test_what_was_chosen_is_given_to_the_new_agent_and_never_to_one_that_goes_on(): void
    {
        $this->actor();
        $setup = new class implements AgentSetup
        {
            /**
             * @var list<string>
             */
            public array $givenTo = [];

            #[Override]
            public function applyTo(StartedConversationData $conversation): void
            {
                $this->givenTo[] = $conversation->agentActorId;
            }
        };
        $data = $this->newAgent(new Some($this->codexAccount('Work')));
        $started = $this->dispatch(new StartAgentCommand(new OnServer(), $data, setup: new Some($setup)));
        $goesOn = ResumeAgentData::new($started->agent->id, $started->conversation()->inbox->id);

        $this->assertThrows(static fn () => new StartAgentCommand(new OnServer(), $goesOn, setup: new Some($setup)), AgentRefused::class);
        $this->assertSame([$started->agent->actorId], $setup->givenTo);
    }

    public function test_an_agent_that_goes_on_keeps_who_it_is_and_may_run_its_turn(): void
    {
        $this->actor();
        $first = $this->startOnServer(new Some($this->codexAccount('Work')));
        $again = $this->goOn($first->agent->actorId, $first->agent->id, $first->conversation()->inbox->id);

        $this->assertTrue($again->mayRunTurn);
        $this->assertTrue($again->opened->isEmpty());
        $this->assertSame($first->agent->actorId, $again->agent->actorId);
        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('inboxes', 1);
        $this->assertDatabaseCount('driver_runs', 0);
    }

    public function test_only_the_agent_itself_goes_on_and_only_in_an_inbox_of_its_own(): void
    {
        $user = $this->actor();
        $started = $this->startOnServer(new Some($this->codexAccount('Work')));
        $agent = $started->agent;
        $strange = $this->openInbox('Elsewhere', $user, $this->newActor())->id;

        $this->assertThrows(
            fn () => $this->goOn($user->actorId(), $agent->id, $started->conversation()->inbox->id),
            static fn (AgentRefused $refused): bool => $refused->refusal === 'agent.place_unavailable',
        );
        $this->assertThrows(
            fn () => $this->goOn($agent->actorId, $agent->id, $strange),
            static fn (AgentRefused $refused): bool => $refused->refusal === 'agent.start_changed',
        );
    }

    public function test_an_agent_of_a_terminal_never_goes_on_at_the_server(): void
    {
        $user = $this->actor();
        $agent = $this->terminalAgent();
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
        $inboxId = $this->openInbox('Talk', $user, $actor)->id;

        $this->assertThrows(
            fn () => $this->goOn($agent->actorId, $agent->id, $inboxId),
            static fn (AgentRefused $refused): bool => $refused->refusal === 'agent.place_unavailable',
        );
    }

    /**
     * A new Codex agent on the server.
     *
     * @param  Option<string>  $accountId
     * @return StartedAgent
     */
    private function startWithOther(): StartedAgent
    {
        $data = NewAgentData::new('codex', 'gpt-6-luna', 'low', 'Ada');
        $other = new AgentChoice(new ClaudeAccountProvider(), 'sonnet', 'medium');

        return $this->dispatch(new StartAgentCommand(new OnServer(), $data, otherwise: [$other]));
    }

    private function startOnServer(Option $accountId = new None()): StartedAgent
    {
        return $this->dispatch(new StartAgentCommand(new OnServer(), $this->newAgent($accountId)));
    }

    /**
     * What a new Codex agent starts with.
     *
     * @param  Option<string>  $accountId
     * @return NewAgentData
     */
    private function newAgent(Option $accountId = new None()): NewAgentData
    {
        return NewAgentData::new(new CodexAccountProvider()->key(), 'gpt-6-luna', 'low', 'Talk', $accountId);
    }

    /**
     * Lets the agent go on at the server in the inbox, as the actor asks.
     */
    private function goOn(string $actorId, string $agentId, string $inboxId): StartedAgent
    {
        $command = new StartAgentCommand(new OnServer(), ResumeAgentData::new($agentId, $inboxId));

        return $this->asActor($actorId, fn (): StartedAgent => $this->dispatch($command));
    }

    /**
     * Asserts that the start is refused with the code and leaves no agent.
     *
     * @param  string  $refusal
     * @param  Closure(): mixed  $start
     */
    private function assertRefused(string $refusal, Closure $start): void
    {
        $this->assertThrows($start, static fn (AgentRefused $refused): bool => $refused->refusal === $refusal);

        $this->assertDatabaseCount('agents', 0);
        $this->assertDatabaseCount('inboxes', 0);
    }
}
