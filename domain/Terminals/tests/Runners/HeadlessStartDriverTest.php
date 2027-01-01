<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\RelayDriver;
use App\Drivers\Codex\TerminalDriver;
use App\Drivers\TerminalProcessReports;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunSightingLog;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Commands\CleanUpAgent\CleanUpAgentCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\BesideRun;
use Domain\Core\Agents\Dto\InLinkedFolder;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Jobs\EndLateStarts;
use Domain\Core\Agents\Jobs\FailEachLostStart;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\HeadlessStartDriver;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\SignsTerminals;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Domain\Terminals\Tests\Support\AssignedChild;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(HeadlessStartDriver::class)]
final class HeadlessStartDriverTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use OffersMachines;
    use ReadsOverview;
    use RecordsNativeChildren;
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;
    use SignsTerminals;
    use TakesStarts;

    /**
     * The migration that gives a child agent on the user's machine its own driver.
     */
    private const string MIGRATION = 'domain/Terminals/database/migrations/2027_01_06_100000_move_local_subagents_to_the_relay_drivers.php';

    public function test_a_child_of_an_agent_in_a_terminal_is_started_by_that_terminal_and_not_in_a_container(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();
        $start = $this->startsOf($parent)[0];

        $this->assertSame(
            ['codex', 'gpt-6-luna', 'low', ''],
            [$start->driver, $start->model, $start->effort, $start->previousRun],
        );

        $this->assertTrue($start->extraFiles->isEmpty());

        $this->assertTrue($start->branch->isEmpty());

        $run = DriverRun::query()->withToken($start->token)->sole();

        $this->assertSame(
            [$chat->driver_run_id, $child->actor_id, DriverRunType::Terminal],
            [$run->id, $run->actor_id, $run->type],
        );

        $this->assertSame([RelayDriver::class, RelayDriver::class], [$child->driver, $run->driver]);
        $this->assertSame($parent->agent_actor_id, $chat->parent_actor_id->get());
        $this->assertSame([], $this->startsOf($parent));
    }

    public function test_a_child_the_terminal_never_gets_going_is_ended_and_its_parent_hears_it_once(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();

        $this->startsOf($parent);

        $this->travel(3)->minutes();

        $this->app->call([new FailEachLostStart(), 'handle']);

        $this->assertSame(AgentStartStatus::Running, AgentStart::query()->forActor($child)->sole()->status);

        $this->travel(2)->minutes();

        $this->app->call([new EndLateStarts(), 'handle']);
        $this->app->call([new EndLateStarts(), 'handle']);

        $filters = MessageFilters::inInbox($receipt->inboxId)->writtenBy($child->asResource());

        $this->assertTrue(DriverRun::query()->findOrFail($chat->driver_run_id)->is_ended);
        $this->assertCount(1, $this->domain(InboxesApi::class)->findMessages($filters));
        $this->assertSame([], $this->startsOf($parent));
    }

    /**
     * @param  list<string>  $tools
     * @param  string  $flag
     * @return void
     */
    #[TestWith([['read', 'web'], ''])]
    #[TestWith([['read'], '--config=web_search="disabled"'])]
    public function test_a_child_starts_without_the_web_when_its_profile_leaves_it_out(array $tools, string $flag): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, $tools);

        $this->assertSame($flag, $this->startsOf($parent)[0]->webFlag->getOrElse(''));
    }

    public function test_a_child_is_told_which_extra_files_a_new_copy_takes(): void
    {
        $parent = $this->startedParent();
        $data = ChangeProjectCopyData::validateAndCreate(['alsoSend' => ['.env', 'certs/local.pem']]);

        $this->asActor($parent->owner_id, fn () => $this->dispatch(
            new ChangeProjectCopyCommand($parent->project_id, $data),
        ));

        $this->dispatchedBy($parent);

        $this->assertSame(".env\ncerts/local.pem", $this->startsOf($parent)[0]->extraFiles->getOrElse(''));
    }

    public function test_a_child_runs_headless_on_the_users_machine_and_runs_its_processes_there(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertFalse($child->worksInAgentContainer());
        $this->assertFalse($child->asResource()->worksInAgentContainer);
        $this->assertFalse($run->worksInAgentContainer());
        $this->assertSame(TerminalDriver::class, $run->processDriver());
    }

    public function test_a_child_is_free_between_its_turns(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertTrue($run->busyNotice()->isEmpty());
        $this->assertSame(RelayDriver::class, Agent::query()->findOrFail($receipt->agentId)->driver);
    }

    #[WritesRecords('an agent of an older version, on the driver it had then')]
    public function test_a_child_from_before_its_own_driver_moves_to_it_with_its_runs_and_its_parent_stays(): void
    {
        $parent = $this->startedParent();
        $child = Agent::query()->findOrFail($this->dispatchedBy($parent)->agentId);
        $parentDriver = Agent::query()->forActorId($parent->agent_actor_id)->sole()->driver;

        Agent::query()->whereKey($child->id)->update(['driver' => AppServerDriver::key()]);
        DriverRun::query()->forActorId($child->actor_id)->update(['driver' => AppServerDriver::key()]);

        $migration = require base_path(self::MIGRATION);

        $migration->up();

        $this->assertSame(RelayDriver::class, $child->refresh()->driver);
        $this->assertSame(RelayDriver::class, DriverRun::query()->forActorId($child->actor_id)->sole()->driver);
        $this->assertSame($parentDriver, Agent::query()->forActorId($parent->agent_actor_id)->sole()->driver);
    }

    #[WritesRecords('an agent of an older version, on the driver it had then')]
    public function test_a_child_from_the_first_days_leaves_the_terminal_driver_and_its_old_runs_stay_on_it(): void
    {
        $parent = $this->startedParent();
        $child = Agent::query()->findOrFail($this->dispatchedBy($parent)->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();

        Agent::query()->whereKey($child->id)->update(['driver' => TerminalDriver::key()]);

        Agent::query()->forActorId($parent->agent_actor_id)->update([
            'driver' => TerminalDriver::key(),
            'model' => 'gpt-6-luna',
        ]);

        DriverRun::query()->forActorId($child->actor_id)->update(['driver' => TerminalDriver::key()]);

        $migration = require base_path(self::MIGRATION);

        $migration->up();

        $this->assertSame(RelayDriver::class, $child->refresh()->driver);
        $this->assertSame(TerminalDriver::class, DriverRun::query()->forActorId($child->actor_id)->sole()->driver);
        $this->assertSame(TerminalDriver::class, Agent::query()->forActorId($parent->agent_actor_id)->sole()->driver);

        $this->startsOf($parent);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->startAgain($chat);

        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertSame(RelayDriver::class, $run->driver);
    }

    public function test_the_run_of_a_child_in_a_copy_gets_its_folder_from_its_driver_and_not_from_the_project(): void
    {
        $receipt = $this->dispatchedBy($this->startedParent(), ['write']);
        $actorId = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $run = DriverRun::query()->where('actor_id', $actorId)->sole();

        $this->assertTrue($run->working_folder->isEmpty());

        $startCall = new HookCall(HookType::SessionStarted->value, ['cwd' => '/copies/ada'], ToolType::Other);
        $insideCall = new HookCall(HookType::SessionStarted->value, ['cwd' => '/copies/ada/src'], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($run->id, $startCall, HookResponse::neutral()));
        $this->dispatch(new RecordHookCallCommand($run->id, $insideCall, HookResponse::neutral()));

        $this->assertSame('/copies/ada', $run->refresh()->working_folder->get());
    }

    public function test_a_message_to_a_child_whose_program_ended_starts_it_again_on_its_session(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();
        $firstRunId = $chat->driver_run_id;

        $this->startsOf($parent);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $message = $this->domain(InboxesApi::class)->send($chat->inbox_id, 'One more thing.');

        $this->app->call([new ReplyToMessage($child->actor_id, $chat->inbox_id, $message->id), 'handle']);
        $this->app->call([new ReplyToMessage($child->actor_id, $chat->inbox_id, $message->id), 'handle']);

        $starts = $this->startsOf($parent);

        $this->assertCount(1, $starts);
        $this->assertSame(strtolower($firstRunId), $starts[0]->previousRun);
        $this->assertTrue($chat->refresh()->isOpen());
    }

    public function test_a_message_to_a_child_that_is_only_quiet_waits_and_starts_no_second_program(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();

        $this->startsOf($parent);

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $message = $this->domain(InboxesApi::class)->send($chat->inbox_id, 'One more thing.');

        $this->app->call([new ReplyToMessage($child->actor_id, $chat->inbox_id, $message->id), 'handle']);

        $this->assertSame([], $this->startsOf($parent));
        $this->assertSame($chat->driver_run_id, $chat->refresh()->driver_run_id);
    }

    public function test_a_child_that_had_to_stop_writes_its_parent_why(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];

        $this->withToken($start->token)
            ->post('/terminal/sessions/end', ['failure' => 'Not signed in.'])
            ->assertNoContent();

        $this->assertStringContainsString(
            'Not signed in.',
            $this->bodiesWrittenBy($receipt->inboxId, Agent::query()->findOrFail($receipt->agentId)->actor_id)[0],
        );
    }

    public function test_a_failed_copy_ends_the_start_and_allows_clean_up(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];
        $child = Agent::query()->findOrFail($receipt->agentId);
        $run = DriverRun::query()->withToken($start->token)->sole();
        $reason = 'Could not make the copy: permission denied.';

        Log::shouldReceive('warning')->once()->with('A terminal agent stopped.', [
            'run' => $run->id,
            'reason' => $reason,
        ]);

        $this->withToken($start->token)->post('/terminal/sessions/end', ['failure' => $reason])->assertNoContent();

        $starts = $this->domain(AgentsApi::class)->findAgentStarts(AgentStartFilters::inInbox($receipt->inboxId));

        $this->assertSame($reason, $starts->sole()->failure->get()->reason);

        $startId = $starts->sole()->id;

        $this->withToken($start->token)->post('/terminal/sessions/end', ['failure' => $reason])->assertNoContent();

        $starts = $this->domain(AgentsApi::class)->findAgentStarts(AgentStartFilters::inInbox($receipt->inboxId));

        $this->assertSame($startId, $starts->sole()->id);
        $this->assertTrue($run->refresh()->is_ended);
        $this->assertStringContainsString($reason, $this->bodiesWrittenBy($receipt->inboxId, $child->actor_id)[0]);

        $command = new CleanUpAgentCommand($child->id, CleanUpAgentData::new());
        $cleaned = $this->asActor($parent->agent_actor_id, fn () => $this->dispatch($command));

        $this->assertTrue($cleaned->isDismissed);
    }

    public function test_a_failed_copy_can_be_tried_again(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, ['write']);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();
        $start = $this->startsOf($parent)[0];

        $this->withToken($start->token)->post('/terminal/sessions/end', ['failure' => 'Copy failed.'])->assertNoContent();

        $this->startAgain($chat);

        $again = $this->startsOf($parent);

        $this->assertCount(1, $again);
        $this->assertNotSame($start->token, $again[0]->token);
    }

    public function test_a_child_whose_session_ended_first_still_writes_its_parent_why_it_stopped_once(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];
        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $run = DriverRun::query()->withToken($start->token)->sole();

        $this->dispatch(new EndDriverRunCommand($run->id));

        foreach (range(1, 2) as $_) {
            $this->withToken($start->token)
                ->post('/terminal/sessions/end', ['failure' => 'Not signed in.'])
                ->assertNoContent();
        }

        $bodies = $this->bodiesWrittenBy($receipt->inboxId, $child);

        $this->assertCount(1, $bodies);
        $this->assertStringContainsString('Not signed in.', $bodies[0]);
    }

    public function test_why_a_child_stopped_answers_its_brief_once(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];
        $run = DriverRun::query()->withToken($start->token)->sole();
        $work = AgentAssignment::query()->where('inbox_id', $receipt->inboxId)->sole();
        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $report = new ReportStoppedWorkCommand($work->id, $run->id, 'I had to stop.', isInTurn: true);

        $this->dispatch($report);
        $this->dispatch($report);

        $this->assertSame(['I had to stop.'], $this->bodiesWrittenBy($receipt->inboxId, $child));

        $replies = $this->domain(InboxesApi::class)->findMessages(
            MessageFilters::inInbox($receipt->inboxId)->answering($work->message_id),
            new MessageHeaders(),
        );

        $this->assertCount(1, $replies);
    }

    public function test_a_child_that_reported_does_not_say_afterwards_that_it_stopped(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];
        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;

        $this->closeWith($child, 'The plan is fine.');

        $this->withToken($start->token)
            ->post('/terminal/sessions/end', ['failure' => 'Lost the connection.'])
            ->assertNoContent();

        $this->assertSame(['The plan is fine.'], $this->bodiesWrittenBy($receipt->inboxId, $child));
    }

    public function test_the_closing_words_of_a_child_answer_the_message_it_received_last(): void
    {
        $receipt = $this->dispatchedBy($this->startedParent());
        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $work = AgentAssignment::query()->where('inbox_id', $receipt->inboxId)->sole();

        $this->closeWith($child, 'The plan is fine.');

        $reply = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($receipt->inboxId)->withQuoteAndFiles()->last(1))
            ->first();

        $this->assertSame('The plan is fine.', $reply->body);
        $this->assertSame($work->message_id, $reply->quotedMessage()->get()->id);
    }

    public function test_a_child_runs_on_the_login_its_user_has_on_that_machine(): void
    {
        $parent = $this->startedParent();
        $accountId = (string) Str::ulid();

        $this->asActor($parent->owner_id, fn (): mixed => $this->dispatch(
            new CreateLocalAccountCommand($accountId, CreateLocalAccountData::new(new CodexAccountProvider())),
        ));

        $receipt = $this->dispatchedBy($parent);

        $this->assertSame($accountId, Agent::query()->findOrFail($receipt->agentId)->account_id);
    }

    #[WritesRecords('an agent in a terminal that works on an account of the journal, not on the login beside it')]
    public function test_a_parent_on_an_account_of_the_journal_starts_a_child_on_the_login_beside_it(): void
    {
        $parent = $this->startedParent();
        $loginId = (string) Str::ulid();

        $heldId = $this->asActor(
            $parent->owner_id,
            fn (): string => $this->heldAccount(new ClaudeAccountProvider(), 'Work'),
        );

        $this->asActor($parent->owner_id, fn (): mixed => $this->dispatch(
            new CreateLocalAccountCommand($loginId, CreateLocalAccountData::new(new CodexAccountProvider())),
        ));

        Agent::query()->forActorId($parent->agent_actor_id)->update(['account_id' => $heldId]);

        $receipt = $this->dispatchedBy($parent);

        $this->assertSame($loginId, Agent::query()->findOrFail($receipt->agentId)->account_id);
    }

    public function test_a_child_beside_a_terminal_asked_for_an_account_that_stays_elsewhere_takes_the_login_there(): void
    {
        $this->actor();

        $heldIds = $this->heldAccountsThatStayWhereMade();
        $parent = $this->startedParent();
        $place = new BesideRun($parent->driverRun->asResource()->origin());

        foreach ($heldIds as [$provider, $heldId]) {
            $this->assertStartsOnTheSignInOfTheMachine($parent->owner_id, $place, $parent, $provider, $heldId);
        }
    }

    public function test_a_chat_in_a_folder_of_your_machine_takes_the_sign_in_of_that_machine(): void
    {
        $this->actor();

        $heldIds = $this->heldAccountsThatStayWhereMade();
        [, $chat] = $this->waitingChat();
        $place = new InLinkedFolder($chat->project_id, $chat->machine_mark->get(), $chat->linked_folder->get());

        foreach ($heldIds as [$provider, $heldId]) {
            $this->assertStartsOnTheSignInOfTheMachine($chat->owner_id, $place, $chat, $provider, $heldId);
        }
    }

    /**
     * An account of the journal for each provider whose sign-ins only work where they were made.
     *
     * @return non-empty-list<array{AccountProvider, string}>
     */
    private function heldAccountsThatStayWhereMade(): array
    {
        $held = [];

        foreach ($this->domain(AccountProviderRegistry::class)->all() as $provider) {
            if (! $provider->signIn()->worksOnOtherMachines()) {
                $held[] = [$provider, $this->heldAccount($provider, "Work {$provider->label()}")];
            }
        }

        $this->assertNotEmpty($held);

        return $held;
    }

    private function assertStartsOnTheSignInOfTheMachine(
        string $ownerId,
        AgentPlace $place,
        TerminalChat $beside,
        AccountProvider $provider,
        string $heldId,
    ): void {
        $models = $provider->models();
        $choice = new AgentChoice($provider, $models->all()[0]->key(), $models->defaultEffortKey());
        $actorId = $place instanceof BesideRun ? $beside->agent_actor_id : $ownerId;

        $started = $this->asActor($actorId, fn (): StartedAgent => $this->domain(AgentsApi::class)->start(
            $place,
            $choice,
            'Ada',
            new Some($heldId),
        ))->conversation();

        $local = Account::query()->localOf($ownerId, $provider)->sole();
        $agent = Agent::query()->forActorId($started->agentActorId)->sole();

        $this->assertSame($local->id, $agent->account_id);
    }

    public function test_the_terminal_is_told_as_of_any_command_and_takes_the_child_once(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);

        $starts = $this->withToken('a-terminal-token')->post(route('terminals.processes'))->assertOk()->json('starts');

        $this->assertStringContainsString('launcher.sh" subagents', $starts[0]['command']);

        $child = Agent::query()->findOrFail($receipt->agentId);
        $session = strtolower(TerminalChat::query()->forAgent($child->actor_id)->sole()->driver_run_id);

        $this->withToken('a-terminal-token')
            ->post(route('terminals.subagents'))
            ->assertJsonPath('subagents.0.session', $session);

        $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertExactJson(['subagents' => []]);
    }

    public function test_the_command_that_starts_a_child_reports_with_its_own_key_what_it_took_and_is_then_sent_once(): void
    {
        $this->dispatchedBy($this->startedParent());

        $poll = fn () => $this->withToken('a-terminal-token')->post(route('terminals.processes'));
        $start = $poll()->assertOk()->json('starts.0');
        $report = "/shell-segments/{$start['process']}";

        $this->withToken($start['key'])->postJson($report, ['signal' => 'started'])->assertNoContent();

        $this->travel(21)->seconds();

        $poll()->assertNoContent();

        $this->withToken($start['key'])
            ->post("{$report}/output", [], ['Journal-Memory' => '2048 no'])
            ->assertNoContent();

        $this->withToken($start['key'])->postJson($report, [
            'signal' => 'stopped',
            'exitCode' => 0,
        ])->assertNoContent();

        $memory = $this->app->make(TerminalProcessReports::class)->memoryOf($start['process'])->get();

        $this->assertSame(2 * 1024 ** 2, $memory->bytes);

        $this->withToken('another-key')->postJson($report, ['signal' => 'started'])->assertUnauthorized();
    }

    public function test_a_child_whose_answer_was_lost_is_given_again_until_the_terminal_says_it_started_it(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $session = strtolower(TerminalChat::query()->forAgent($child->actor_id)->sole()->driver_run_id);

        $this->withToken('a-terminal-token')->post(route('terminals.processes'))->assertOk();

        $this->withToken('a-terminal-token')
            ->post(route('terminals.subagents'))
            ->assertJsonPath('subagents.0.session', $session);

        $this->travel(31)->seconds();

        $starts = $this->withToken('a-terminal-token')->post(route('terminals.processes'))->assertOk()->json('starts');

        $this->assertStringContainsString('launcher.sh" subagents', end($starts)['command']);

        $this->withToken('a-terminal-token')
            ->post(route('terminals.subagents'))
            ->assertJsonPath('subagents.0.session', $session);

        $this->withToken('a-terminal-token')->post(route('terminals.subagents'), ['started' => $session])->assertOk();

        $this->travel(31)->seconds();

        $this->withToken('a-terminal-token')->post(route('terminals.processes'));
        $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertExactJson(['subagents' => []]);
    }

    public function test_a_waiting_child_outlives_the_cache_and_is_handed_over_once(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent);

        Cache::clear();

        $starts = $this->withToken('a-terminal-token')->post(route('terminals.processes'))->assertOk()->json('starts');

        $this->assertCount(1, $starts);

        $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertJsonCount(1, 'subagents');
        $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertJsonCount(0, 'subagents');
    }

    public function test_a_child_the_terminal_never_says_it_started_is_ended_after_three_tries(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);

        foreach (range(1, 3) as $send) {
            $this->withToken('a-terminal-token')->post(route('terminals.processes'));
            $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertJsonCount(1, 'subagents');

            $this->travel(31)->seconds();
        }

        $this->withToken('a-terminal-token')->post(route('terminals.processes'));

        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;

        $reason = __('terminals.started_agent.never_started');

        $this->assertStringContainsString($reason, $this->bodiesWrittenBy($receipt->inboxId, $child)[0]);
    }

    public function test_a_child_that_works_is_never_ended_for_a_terminal_that_does_not_say_it_started_it(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);

        $this->withToken('a-terminal-token')->post(route('terminals.processes'));

        $start = $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->json('subagents.0');

        $this->withToken($start['token'])->postJson("/hooks/{$start['driver']}", [
            'hook_event_name' => 'SessionStart',
            'session_id' => 'a-session',
            'source' => 'startup',
        ])->assertOk();

        foreach (range(1, 4) as $poll) {
            $this->travel(31)->seconds();

            $this->withToken('a-terminal-token')->post(route('terminals.processes'));

            $this->withToken('a-terminal-token')
                ->post(route('terminals.subagents'))
                ->assertExactJson(['subagents' => []]);
        }

        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;

        $this->assertSame([], $this->bodiesWrittenBy($receipt->inboxId, $child));
        $this->assertFalse(DriverRun::query()->where('actor_id', $child)->sole()->is_ended);
    }

    public function test_a_child_whose_first_call_was_cut_off_is_not_ended_as_one_that_never_started(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);

        $this->withToken('a-terminal-token')->post(route('terminals.processes'));
        $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertJsonCount(1, 'subagents');

        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $run = DriverRun::query()->where('actor_id', $child)->sole();

        $this->app->make(RunSightingLog::class)->note($run->id);

        foreach (range(1, 3) as $poll) {
            $this->travel(31)->seconds();

            $this->withToken('a-terminal-token')->post(route('terminals.processes'));
        }

        $this->assertFalse($run->hasNewestHookCalls());
        $this->assertSame([], $this->bodiesWrittenBy($receipt->inboxId, $child));
        $this->assertFalse($run->refresh()->is_ended);
    }

    #[TestWith(['/Users/ada/project', '/src'])]
    #[WritesRecords('the folder of a run, which only a program on a machine reports')]
    #[TestWith(['/Users/ada/.local/share/journal/worktrees/ada-builder/project', '/domain/Plugins'])]
    public function test_a_child_that_went_into_a_folder_of_its_own_can_go_back_and_no_further(
        string $folder,
        string $inside,
    ): void {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, ['read', 'shell']);
        $start = $this->startsOf($parent)[0];
        $agent = Agent::query()->findOrFail($receipt->agentId);

        $this->withToken($start->token)->postJson("/hooks/{$start->driver}", [
            'hook_event_name' => 'SessionStart',
            'session_id' => 'a-session',
            'source' => 'startup',
        ])->assertOk();

        $this->readOverviewAs($this->domain(ActorResolver::class)->actorOf($agent->actor_id));

        DriverRun::query()->where('actor_id', $agent->actor_id)
            ->sole()
            ->forceFill(['working_folder' => '/Users/ada/project'])
            ->save();

        $reply = fn (
            string $command,
        ): string => (string) $this->withToken($start->token)->postJson("/hooks/{$start->driver}", [
            'hook_event_name' => 'PreToolUse',
            'session_id' => 'a-session',
            'cwd' => $folder.$inside,
            'tool_name' => 'Bash',
            'tool_use_id' => Str::random(8),
            'tool_input' => ['command' => $command],
        ])->assertOk()->getContent();

        $this->assertStringNotContainsString('outside your folder', $reply("cd {$folder}"));
        $this->assertStringContainsString('outside your folder', $reply('touch /Users/ada/notes.txt'));
    }

    public function test_a_child_reads_its_own_saved_output_and_what_a_message_to_it_names(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];
        $agent = Agent::query()->findOrFail($receipt->agentId);

        $this->withToken($start->token)->postJson("/hooks/{$start->driver}", [
            'hook_event_name' => 'SessionStart',
            'session_id' => 'a-session',
            'source' => 'startup',
        ])->assertOk();

        $this->readOverviewAs($this->domain(ActorResolver::class)->actorOf($agent->actor_id));

        $runId = DriverRun::query()->where('actor_id', $agent->actor_id)->sole()->id;
        $output = "/Users/ada/project/.journal/localhost/chats/{$runId}";

        $this->asActor($parent->agent_actor_id, fn (): mixed => $this->domain(InboxesApi::class)->send(
            $receipt->inboxId,
            'Look at /Users/ada/plans too.',
        ));

        $isRefused = fn (string $command): bool => str_contains(
            (string) $this->withToken($start->token)->postJson("/hooks/{$start->driver}", [
                'hook_event_name' => 'PreToolUse',
                'session_id' => 'a-session',
                'cwd' => '/Users/ada/.local/share/journal/worktrees/ada-builder/project',
                'tool_name' => 'Bash',
                'tool_use_id' => Str::random(8),
                'tool_input' => ['command' => $command],
            ])->assertOk()->getContent(),
            'outside your folder',
        );

        $this->assertFalse($isRefused("cat {$output}/sessions/one.txt"));
        $this->assertFalse($isRefused('cat /Users/ada/plans/day.md'));
        $this->assertTrue($isRefused("cat {$output}/journal-mcp.json"));
        $this->assertTrue($isRefused('cat '.str_replace($runId, (string) Str::ulid(), $output).'/sessions/one.txt'));
        $this->assertTrue($isRefused('cat /Users/ada/plans/.env'));
        $this->assertTrue($isRefused('echo done > /Users/ada/plans/day.md'));
        $this->assertTrue($isRefused('rm /Users/ada/plans/day.md'));
    }

    public function test_a_terminal_that_cannot_start_a_child_says_so_to_the_parent(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);

        $this->withToken('a-terminal-token')->post(route('terminals.subagents'), ['unable' => 1])->assertOk();

        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;

        $this->assertStringContainsString(__('terminals.started_agent.terminal_too_old'), $this->bodiesWrittenBy($receipt->inboxId, $child)[0]);
    }

    public function test_a_parent_in_many_inboxes_with_its_children_still_runs_them_on_its_users_login(): void
    {
        $parent = $this->startedParent();
        $accountId = (string) Str::ulid();

        $this->asActor($parent->owner_id, fn (): mixed => $this->dispatch(
            new CreateLocalAccountCommand($accountId, CreateLocalAccountData::new(new CodexAccountProvider())),
        ));

        $agent = Agent::query()->forActorId($parent->agent_actor_id)->firstOrFail();

        foreach (range(1, 21) as $number) {
            $this->travel(1)->seconds();

            $this->openInbox("Subagent {$number}", [$agent]);
        }

        $receipt = $this->dispatchedBy($parent);

        $this->assertSame($accountId, Agent::query()->findOrFail($receipt->agentId)->account_id);
    }

    /**
     * Lets the child agent read its overview and its brief, and end its turn with the words.
     */
    private function closeWith(string $childId, string $words): void
    {
        $child = $this->domain(ActorResolver::class)->actorOf($childId);
        $work = AgentAssignment::query()->where('child_actor_id', $childId)->sole();

        $this->readOverviewAs($child);

        $this->asActor(
            $child,
            fn () => $this->domain(InboxesApi::class)->read($work->inbox_id, [$work->message_id => 1]),
        );

        $call = new HookCall('Stop', ['last_assistant_message' => $words], ToolType::Other);
        $response = $this->dispatch(new ListenHookCommand($childId, $call));

        $this->assertSame(HookDecision::Neutral, $response->decision, $response->reason->getOrElse(''));
    }

    public function test_a_reader_works_in_the_folder_of_its_host_and_a_writer_on_a_branch_it_keeps(): void
    {
        $parent = $this->startedParent();
        $reader = $this->chatOf($this->dispatchedBy($parent));
        $writer = $this->chatOf($this->dispatchedBy($parent, ['write'], role: 'Bo'));

        [$readerStart, $writerStart] = $this->startsOf($parent);

        $this->assertSame([$parent->agent_actor_id, $parent->owner_id], [
            $writer->parent_actor_id->get(),
            $writer->owner_id,
        ]);

        $this->assertSame([false, true], [$reader->is_in_copy, $writer->is_in_copy]);
        $this->assertTrue($readerStart->branch->isEmpty());
        $this->assertStringStartsWith('journal/bo-', $writerStart->branch->get());

        $this->dispatch(new DisconnectTerminalChatCommand($writer->id));
        $this->startAgain($writer);

        $this->assertSame($writerStart->branch->get(), $this->startsOf($parent)[0]->branch->get());
    }

    public function test_a_child_goes_on_once_for_two_requests_at_the_same_place(): void
    {
        $parent = $this->startedParent();
        $chat = $this->chatOf($this->dispatchedBy($parent));

        $this->startsOf($parent);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $ended = $chat->fresh();
        $place = new AtPreviousHost($chat->id, $ended->driver_run_id, $ended->version);
        $started = $this->resumeAt($place, $chat);

        $this->assertThrows(
            fn () => $this->resumeAt($place, $chat),
            static fn (TerminalChatRefused $refused): bool => $refused->refusal === 'terminal_chat.changed',
        );

        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertSame($run->id, $started->runId->get());
        $this->assertSame([RelayDriver::class, DriverRunType::Terminal], [$run->driver, $run->type]);
        $this->assertDatabaseCount('driver_runs', 3);
    }

    public function test_no_agent_starts_beside_a_terminal_that_is_gone(): void
    {
        $parent = $this->startedParent();
        $place = new BesideRun($parent->driverRun->asResource()->origin());

        $this->dispatch(new EndDriverRunCommand($parent->driver_run_id));

        $this->assertThrows(
            fn () => $this->domain(AgentsApi::class)->start($place, new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'low'), 'Ada'),
            TerminalChatRefused::class,
        );

        $this->assertDatabaseCount('agents', 1);
    }

    public function test_work_for_an_agent_of_a_connected_machine_waits_there_and_never_starts_at_the_terminal(): void
    {
        $parent = $this->startedParent();
        $start = $this->startOnMachine($this->onlineMachine(), $parent->driverRun->asResource());
        $child = $this->asActor($parent->agent_actor_id, fn (): StartedAgent => $this->dispatch($start))->conversation();

        $this->dispatch(new EndDriverRunCommand(MachineAgent::query()->sole()->run_id));

        $runs = DriverRun::query()->count();

        $this->sendTo($child, $parent);

        $this->assertSame([], $this->startsOf($parent));
        $this->assertDatabaseCount('driver_runs', $runs);
        $this->assertWorkWaitsFor($child->agentActorId, $child->inbox->id);
    }

    public function test_work_for_a_child_whose_account_was_taken_away_waits_and_starts_nothing(): void
    {
        $this->actor();

        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Work');
        $parent = $this->startedParent();
        $place = new BesideRun($parent->driverRun->asResource()->origin());

        $choice = new AgentChoice(new ClaudeAccountProvider(), 'haiku', 'low');

        $child = $this->asActor($parent->agent_actor_id, fn (): StartedAgent => $this->domain(AgentsApi::class)->start(
            $place,
            $choice,
            'Ada',
            new Some($accountId),
        ))->conversation();

        $this->startsOf($parent);

        $this->dispatch(new ShareAccountCommand($accountId, isAllowed: false));
        $this->dispatch(new EndDriverRunCommand(TerminalChat::query()->forAgent($child->agentActorId)->sole()->driver_run_id));

        $this->sendTo($child, $parent);

        $this->assertSame([], $this->startsOf($parent));
        $this->assertDatabaseCount('driver_runs', 2);
        $this->assertWorkWaitsFor($child->agentActorId, $child->inbox->id);
    }

    /**
     * Sends the child agent a message of its parent, and has it delivered.
     */
    private function sendTo(StartedConversationData $child, TerminalChat $parent): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $send = static fn (): MessageHeader => $inboxes->send($child->inbox->id, 'Go on.');
        $message = $this->asActor($parent->agent_actor_id, $send);

        $this->app->call([new ReplyToMessage($child->agentActorId, $child->inbox->id, $message->id), 'handle']);
    }

    /**
     * The chat of the child agent.
     */
    private function chatOf(AssignedChild $child): TerminalChat
    {
        return TerminalChat::query()->forAgent(Agent::query()->findOrFail($child->agentId)->actor_id)->sole();
    }

    /**
     * Asserts that a message in the inbox still waits for the agent.
     */
    private function assertWorkWaitsFor(string $actorId, string $inboxId): void
    {
        $agent = $this->app->make(ActorResolver::class)->actorOf($actorId);
        $filters = MessageFilters::inInbox($inboxId)->unreadBy($agent);

        $this->assertTrue($this->domain(InboxesApi::class)->messageExists($filters));
    }
}
