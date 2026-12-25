<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Runners;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\RelayDriver;
use App\Drivers\Codex\TerminalDriver;
use App\Drivers\TerminalProcessQueue;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunSightingLog;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\StartLocalSubagentAgain\StartLocalSubagentAgainCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\LocalSubagentRunner;
use Domain\Terminals\Tests\Concerns\DispatchesLocalSubagents;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(LocalSubagentRunner::class)]
final class LocalSubagentRunnerTest extends EngineTestCase
{
    use DispatchesLocalSubagents;
    use ReadsOverview;
    use RecordsNativeChildren;
    use ResolvesMessages;
    use SeedsInbox;
    use SeedsToolkitImages;

    /**
     * The migration that gives a subagent on the user's machine its own driver.
     */
    private const string MIGRATION = 'domain/Terminals/database/migrations/2027_01_06_100000_move_local_subagents_to_the_relay_drivers.php';

    public function test_a_subagent_of_an_agent_in_a_terminal_is_started_by_that_terminal_and_not_in_a_container(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $child = Agent::query()->findOrFail($receipt->agentId);
        $chat = TerminalChat::query()->forAgent($child->actor_id)->sole();
        $start = $this->startsOf($parent)[0];

        $this->assertSame(
            ['codex', 'gpt-6-luna', 'low', '', ''],
            [$start->driver, $start->model, $start->effort, $start->branch, $start->previousRun],
        );

        $run = DriverRun::query()->withToken($start->token)->sole();

        $this->assertSame(
            [$chat->driver_run_id, $child->actor_id, DriverRunType::Terminal],
            [$run->id, $run->actor_id, $run->type],
        );

        $this->assertSame([RelayDriver::class, RelayDriver::class], [$child->driver, $run->driver]);
        $this->assertSame($parent->agent_actor_id, $chat->parent_actor_id->get());
        $this->assertTrue($receipt->checkout->isEmpty());
        $this->assertSame([], $this->startsOf($parent));
    }

    /**
     * @param  list<string>  $tools
     * @param  string  $flag
     * @return void
     */
    #[TestWith([['read'], '--config=web_search="disabled"'])]
    #[TestWith([['read', 'web'], ''])]
    public function test_a_subagent_starts_without_the_web_when_its_profile_leaves_it_out(array $tools, string $flag): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, $tools);

        $this->assertSame($flag, $this->startsOf($parent)[0]->webFlag->getOrElse(''));
    }

    public function test_a_subagent_with_an_image_goes_to_a_container_which_needs_a_folder_the_journal_reaches(): void
    {
        $parent = $this->startedParent();

        $this->codexAccount('Work');

        $image = $this->createBuiltImage('Web tools');

        $this->assertThrows(fn () => $this->dispatchedBy($parent, imageId: $image->id), ProjectRefused::class);

        $this->assertSame([], $this->startsOf($parent));
        $this->assertDatabaseCount('toolkit_image_choices', 0);
    }

    public function test_a_subagent_runs_headless_on_the_users_machine_and_runs_its_processes_there(): void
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

    public function test_a_subagent_is_free_between_its_turns(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertTrue($run->busyNotice()->isEmpty());
        $this->assertSame(RelayDriver::class, Agent::query()->findOrFail($receipt->agentId)->driver);
    }

    public function test_a_subagent_started_again_stays_on_its_headless_driver(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $chat = TerminalChat::query()->forAgent(Agent::query()->findOrFail($receipt->agentId)->actor_id)->sole();

        $this->startsOf($parent);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new StartLocalSubagentAgainCommand($chat->id));

        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertSame([RelayDriver::class, DriverRunType::Terminal], [$run->driver, $run->type]);
    }

    public function test_a_subagent_from_before_its_own_driver_moves_to_it_with_its_runs_and_its_parent_stays(): void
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

    public function test_a_subagent_from_the_first_days_leaves_the_terminal_driver_and_its_old_runs_stay_on_it(): void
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
        $this->dispatch(new StartLocalSubagentAgainCommand($chat->id));

        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertSame(RelayDriver::class, $run->driver);
    }

    public function test_a_subagent_that_may_change_files_gets_a_branch_of_its_own_and_keeps_it(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, ['write']);
        $chat = TerminalChat::query()->forAgent(Agent::query()->findOrFail($receipt->agentId)->actor_id)->sole();
        $first = $this->startsOf($parent)[0]->branch;

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new StartLocalSubagentAgainCommand($chat->id));

        $this->assertTrue($chat->is_in_copy);
        $this->assertStringStartsWith('journal/ada-', $first);
        $this->assertSame($first, $this->startsOf($parent)[0]->branch);
    }

    public function test_the_run_of_a_subagent_in_a_copy_gets_its_folder_from_its_driver_and_not_from_the_project(): void
    {
        $receipt = $this->dispatchedBy($this->startedParent(), ['write']);
        $actorId = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $run = DriverRun::query()->where('actor_id', $actorId)->sole();

        $this->assertTrue($run->working_folder->isEmpty());

        $start = new HookCall(HookType::SessionStarted->value, ['cwd' => '/copies/ada'], ToolType::Other);
        $elsewhere = new HookCall(HookType::SessionStarted->value, ['cwd' => '/elsewhere'], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($run->id, $start, HookResponse::neutral()));
        $this->dispatch(new RecordHookCallCommand($run->id, $elsewhere, HookResponse::neutral()));

        $this->assertSame('/copies/ada', $run->refresh()->working_folder->get());
    }

    public function test_a_message_to_a_subagent_whose_program_ended_starts_it_again_on_its_session(): void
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

    public function test_the_same_request_gives_the_same_receipt_after_the_settings_of_the_subagent_changed(): void
    {
        $parent = $this->startedParent();
        $first = $this->dispatchedBy($parent, ['read', 'write']);

        $child = Agent::query()->findOrFail($first->agentId);

        $child->model = 'gpt-6.3-astra';

        $child->save();

        $profileId = (string) DB::table('profiles')->where('name', 'Critic')->value('id');
        $command = new DispatchAgentCommand($profileId, DispatchAgentData::new('Ada', 'Judge the plan.'));

        $again = $this->asActor($parent->agent_actor_id, function () use ($parent, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($parent->driverRun->asResource());

            return $this->dispatch($command);
        });

        $this->assertSame(WorkspaceMode::Worktree, $first->workspaceMode);
        $this->assertEquals($first->toArray(), $again->toArray());
    }

    public function test_a_subagent_that_had_to_stop_writes_its_parent_why(): void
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

    public function test_a_subagent_whose_session_ended_first_still_writes_its_parent_why_it_stopped_once(): void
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

    public function test_why_a_subagent_stopped_answers_its_brief_once(): void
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

    public function test_a_subagent_that_reported_does_not_say_afterwards_that_it_stopped(): void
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

    public function test_the_closing_words_of_a_subagent_answer_the_message_it_received_last(): void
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

    public function test_a_subagent_runs_on_the_login_its_user_has_on_that_machine(): void
    {
        $parent = $this->startedParent();
        $login = (string) Str::ulid();

        $this->asActor($parent->owner_id, fn (): mixed => $this->dispatch(
            new CreateLocalAccountCommand($login, CreateLocalAccountData::new(new CodexAccountProvider())),
        ));

        $receipt = $this->dispatchedBy($parent);

        $this->assertSame($login, Agent::query()->findOrFail($receipt->agentId)->account_id);
    }

    public function test_the_terminal_is_told_as_of_any_command_and_takes_the_subagent_once(): void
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

    public function test_the_command_that_starts_a_subagent_reports_with_its_own_key_what_it_took_and_is_then_sent_once(): void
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

        $memory = $this->app->make(TerminalProcessQueue::class)->memoryOf($start['process'])->get();

        $this->assertSame(2 * 1024 ** 2, $memory->bytes);

        $this->withToken('another-key')->postJson($report, ['signal' => 'started'])->assertUnauthorized();
    }

    public function test_a_subagent_whose_answer_was_lost_is_given_again_until_the_terminal_says_it_started_it(): void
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

    public function test_a_waiting_subagent_outlives_the_cache_and_is_handed_over_once(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent);

        Cache::clear();

        $starts = $this->withToken('a-terminal-token')->post(route('terminals.processes'))->assertOk()->json('starts');

        $this->assertCount(1, $starts);

        $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertJsonCount(1, 'subagents');
        $this->withToken('a-terminal-token')->post(route('terminals.subagents'))->assertJsonCount(0, 'subagents');
    }

    public function test_a_subagent_the_terminal_never_says_it_started_is_ended_after_three_tries(): void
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

        $this->assertStringContainsString('three tries', $this->bodiesWrittenBy($receipt->inboxId, $child)[0]);
    }

    public function test_a_subagent_that_works_is_never_ended_for_a_terminal_that_does_not_say_it_started_it(): void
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

    public function test_a_subagent_whose_first_call_was_cut_off_is_not_ended_as_one_that_never_started(): void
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

    #[TestWith(['/Users/ada/.local/share/journal/worktrees/ada-builder/project', '/domain/Plugins'])]
    #[TestWith(['/Users/ada/project', '/src'])]
    public function test_a_subagent_that_went_into_a_folder_of_its_own_can_go_back_and_no_further(
        string $folder,
        string $inside,
    ): void {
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

        $this->assertStringNotContainsString('outside your own folder', $reply("cd {$folder}"));
        $this->assertStringContainsString('outside your own folder', $reply('cat /Users/ada/notes.txt'));
    }

    public function test_a_subagent_reads_its_own_saved_output_and_what_a_message_to_it_names(): void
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
            'outside your own folder',
        );

        $this->assertFalse($isRefused("cat {$output}/sessions/one.txt"));
        $this->assertFalse($isRefused('cat /Users/ada/plans/day.md'));
        $this->assertTrue($isRefused("cat {$output}/journal-mcp.json"));
        $this->assertTrue($isRefused('cat '.str_replace($runId, (string) Str::ulid(), $output).'/sessions/one.txt'));
        $this->assertTrue($isRefused('cat /Users/ada/plans/.env'));
        $this->assertTrue($isRefused('echo done > /Users/ada/plans/day.md'));
        $this->assertTrue($isRefused('rm /Users/ada/plans/day.md'));
    }

    public function test_a_terminal_that_cannot_start_a_subagent_says_so_to_the_parent(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);

        $this->withToken('a-terminal-token')->post(route('terminals.subagents'), ['unable' => 1])->assertOk();

        $child = Agent::query()->findOrFail($receipt->agentId)->actor_id;

        $this->assertStringContainsString('choose Update', $this->bodiesWrittenBy($receipt->inboxId, $child)[0]);
    }

    public function test_a_parent_in_many_inboxes_with_its_subagents_still_runs_them_on_its_users_login(): void
    {
        $parent = $this->startedParent();
        $login = (string) Str::ulid();

        $this->asActor($parent->owner_id, fn (): mixed => $this->dispatch(
            new CreateLocalAccountCommand($login, CreateLocalAccountData::new(new CodexAccountProvider())),
        ));

        $agent = Agent::query()->forActorId($parent->agent_actor_id)->firstOrFail();

        foreach (range(1, 21) as $number) {
            $this->travel(1)->seconds();

            $this->openInbox("Subagent {$number}", [$agent]);
        }

        $receipt = $this->dispatchedBy($parent);

        $this->assertSame($login, Agent::query()->findOrFail($receipt->agentId)->account_id);
    }

    public function test_a_subagent_in_the_driver_of_a_terminal_starts_one_in_that_terminal_and_is_its_parent(): void
    {
        $terminal = $this->startedParent();
        $host = Agent::query()->forActorId($terminal->agent_actor_id)->sole()->asResource();
        $native = $this->startedChildOf($host, $terminal->driverRun->id);

        $this->dispatchedBy($terminal);

        $this->startsOf($terminal);

        $profileId = (string) DB::table('profiles')->where('name', 'Critic')->value('id');
        $command = new DispatchAgentCommand($profileId, DispatchAgentData::new('Bo', 'Judge the tests.'));
        $run = $this->observedRunOf($native, $terminal->driverRun->id);

        $receipt = $this->asActor($native->actorId, function () use ($run, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($run);

            return $this->dispatch($command);
        });

        $this->assertSame($native->id, $receipt->parentId);
        $this->assertSame($native->id, Agent::query()->findOrFail($receipt->agentId)->parent_id->get());
        $this->assertCount(1, $this->startsOf($terminal));

        $filters = InboxFilters::all()->withMembers()->only($receipt->inboxId);
        $chat = $this->domain(InboxesApi::class)->findMany($filters)[$receipt->inboxId];

        $this->assertContains($native->actorId, $chat->memberActorIds());
    }

    public function test_a_terminal_that_is_away_starts_no_subagent_in_a_container_instead(): void
    {
        $parent = $this->startedParent();

        $parent->is_connected = false;

        $parent->save();

        $this->assertThrows(
            fn () => $this->dispatchedBy($parent),
            static fn (DelegationRefused $refused): bool => $refused->refusal === 'delegation.terminal_away',
        );

        $this->assertDatabaseCount('agent_assignments', 0);
    }

    /**
     * Lets the subagent read its overview and its brief, and end its turn with the words.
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

        $ended = new HookCall('Stop', ['last_assistant_message' => $words], ToolType::Other);
        $response = $this->dispatch(new ListenHookCommand($childId, $ended));

        $this->assertSame(HookDecision::Neutral, $response->decision, $response->reason->getOrElse(''));
    }
}
