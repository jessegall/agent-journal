<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Commands\RestartDroppedAgent\RestartDroppedAgentCommand;
use Domain\Core\Agents\Jobs\RestartDroppedAgent;
use Domain\Core\Agents\Models\AgentRestart;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RestartDroppedAgentCommand::class)]
final class RestartDroppedAgentTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    /**
     * The actor of the child agent that was started last.
     */
    private string $childActorId = '';

    public function test_a_child_whose_program_ends_in_a_turn_is_noted_to_be_started_again(): void
    {
        $parent = $this->startedParent();

        $this->endProgramOf($this->startedChild($parent));

        $this->assertSame(0, AgentRestart::query()->sole()->tries);
        $this->assertCount(0, $this->startsOf($parent));
    }

    public function test_the_child_is_started_once_when_the_try_is_due(): void
    {
        $parent = $this->startedParent();
        $this->endProgramOf($this->startedChild($parent));
        $this->travel(11)->seconds();

        $this->restart();

        $this->assertSame(1, AgentRestart::query()->sole()->tries);
        $this->assertCount(1, $this->startsOf($parent));
    }

    public function test_a_try_whose_program_fails_before_its_first_turn_is_followed_by_the_next_one(): void
    {
        $parent = $this->startedParent();
        $this->endProgramOf($this->startedChild($parent));
        $this->travel(11)->seconds();
        $this->restart();
        $token = $this->startsOf($parent)[0]->token;

        $this->withToken($token)->post('/terminal/sessions/end', ['failure' => 'Copy failed.'])->assertNoContent();

        $restart = AgentRestart::query()->sole();

        $this->assertSame(1, $restart->tries);
        $this->assertTrue($restart->due_at->isDefined());
    }

    public function test_a_child_without_room_is_started_again_and_the_agent_above_hears_when(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChild($parent);
        $failure = 'Selected model is at capacity.';

        $this->withToken($start->token)
            ->post('/terminal/sessions/end', ['failure' => $failure, 'noRoom' => '1'])
            ->assertNoContent();

        $restart = AgentRestart::query()->sole();
        $notices = ActorFrame::query()
            ->where('actor_id', $parent->agent_actor_id)
            ->where('type', StateTypeRegistry::nameOfClass(HeldNoticesState::class))
            ->option()
            ->map(static fn (ActorFrame $frame): array => array_keys($frame->data['heldNotices'] ?? []))
            ->getOrElse([]);

        $this->assertContains("without-room:{$this->childActorId}:{$restart->due_at->get()}", $notices);

        $this->travel(11)->seconds();
        $this->restart();

        $this->assertCount(1, $this->startsOf($parent));
    }

    public function test_a_child_whose_program_fails_before_its_first_turn_did_not_drop_out(): void
    {
        $parent = $this->startedParent();
        $this->dispatchedBy($parent);
        $token = $this->startsOf($parent)[0]->token;

        $this->withToken($token)->post('/terminal/sessions/end', ['failure' => 'Copy failed.'])->assertNoContent();

        $this->assertDatabaseCount('agent_restarts', 0);
    }

    #[WritesRecords('the three tries made, which would each take a whole run here')]
    public function test_an_agent_is_given_up_when_it_drops_out_after_the_third_try(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChild($parent);
        DB::table('agent_restarts')->insert([
            'id' => (string) Str::ulid(),
            'actor_id' => $this->childActorId,
            'run_id' => DriverRun::query()->withToken($start->token)->sole()->id,
            'tries' => 3,
        ]);

        $this->endProgramOf($start);

        $this->assertTrue(AgentRestart::query()->sole()->given_up_at->isDefined());
    }

    public function test_an_agent_that_was_stopped_stays_stopped(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChild($parent);
        $this->dispatch(new StopDriverRunCommand(DriverRun::query()->withToken($start->token)->sole()->id));

        $this->endProgramOf($start);
        $this->travel(11)->seconds();
        $this->restart();

        $this->assertDatabaseCount('agent_restarts', 0);
        $this->assertCount(0, $this->startsOf($parent));
    }

    #[WritesRecords('a chat that already goes on without its terminal')]
    public function test_a_main_agent_that_goes_on_by_itself_is_not_started_a_second_time(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();
        DB::table('terminal_chats')->where('id', $chat->id)->update(['runs_without_terminal' => true]);
        $this->dispatch(new RecordTerminalMachineCommand($chat->id, '0123456789abcdef0123456789abcdef'));
        $this->domain(InboxesApi::class)->send($chat->inbox_id, 'Go on.');
        $this->dispatch(new ReceiveHookCallCommand($run->id, new HookCall('UserPromptSubmit', [], ToolType::Other)));
        $this->travel(TerminalChat::RETURN_MINUTES + 10)->minutes();

        $this->dispatch(new EndQuietTerminalRunCommand($chat->id));

        $this->assertTrue($chat->refresh()->start_wanted_since->isDefined());
        $this->assertDatabaseCount('agent_restarts', 0);
    }

    public function test_a_killed_claude_without_a_terminal_is_asked_to_start_again(): void
    {
        $chat = $this->killedChat(new ClaudeAccountProvider(), 'haiku');

        $this->travel(11)->seconds();
        $this->restart();

        $this->assertTrue($chat->refresh()->start_wanted_since->isDefined());
        $this->assertTrue($chat->start_failure->isEmpty());
        $this->assertSame(1, AgentRestart::query()->sole()->tries);
    }

    public function test_a_start_that_still_waits_for_its_machine_is_no_further_try(): void
    {
        $chat = $this->killedChat(new CodexAccountProvider(), 'gpt-6-luna');
        $this->travel(11)->seconds();
        $this->restart();

        $this->travel(61)->seconds();
        $this->restart();

        $this->assertTrue($chat->refresh()->start_wanted_since->isDefined());
        $this->assertSame(1, AgentRestart::query()->sole()->tries);
    }

    /**
     * A chat without its terminal whose program was killed in a turn, reported as the launcher reports it.
     */
    #[WritesRecords('a chat that already goes on without its terminal')]
    private function killedChat(AccountProvider $provider, string $model): TerminalChat
    {
        $run = $this->startedChatOn($provider, $model, 'a-terminal-token', 'a1b2c3');
        $chat = TerminalChat::query()->forRun($run->id)->sole();
        $this->childActorId = $chat->agent_actor_id;

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, '0123456789abcdef0123456789abcdef'));
        DB::table('terminal_chats')->where('id', $chat->id)->update(['runs_without_terminal' => true]);
        $this->domain(InboxesApi::class)->send($chat->inbox_id, 'Go on.');
        $this->dispatch(new ReceiveHookCallCommand($run->id, new HookCall('UserPromptSubmit', [], ToolType::Other)));

        $this->withToken('a-terminal-token')->post(route('terminals.end'), ['failure' => 'Killed'])->assertNoContent();

        return $chat->refresh();
    }

    /**
     * A child agent of the parent that is in a turn.
     */
    private function startedChild(TerminalChat $parent): TerminalAgentStartData
    {
        $this->dispatchedBy($parent);

        return $this->startedAgain($parent);
    }

    /**
     * The start the parent's terminal is asked for, in a turn.
     */
    private function startedAgain(TerminalChat $parent): TerminalAgentStartData
    {
        $start = $this->startsOf($parent)[0];
        $this->travel(1)->seconds();
        $this->beginTurnOf($start);

        return $start;
    }

    /**
     * Sends the first prompt of the child agent's driver to the journal.
     */
    private function beginTurnOf(TerminalAgentStartData $start): void
    {
        $run = DriverRun::query()->withToken($start->token)->sole();
        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'Judge the plan.'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->childActorId = $run->actor_id;

        $this->asActor($run->actor_id, function () use ($run, $call): void {
            $this->app->make(CurrentRun::class)->enter($run->asResource());

            $this->dispatch(new ReceiveHookCallCommand($run->id, $call));
        });
    }

    /**
     * Ends the program of the child agent, as when it is killed.
     */
    private function endProgramOf(TerminalAgentStartData $start): void
    {
        $this->withToken($start->token)->post('/terminal/sessions/end')->assertNoContent();
    }

    /**
     * Runs the job that makes the try of the child agent.
     */
    private function restart(): void
    {
        $this->app->call([new RestartDroppedAgent($this->childActorId), 'handle']);
    }
}
