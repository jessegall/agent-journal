<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\HookProtocol;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Controllers\SignTerminalChatController;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Tests\Concerns\AsksInTerminals;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Terminals\Tests\Concerns\SignsTerminals;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(SignTerminalChatController::class)]
final class SignTerminalChatControllerTest extends EngineTestCase
{
    use AsksInTerminals;
    use DispatchesLocalAgents;
    use SignsTerminals;

    private const string TOKEN = 'a-token-of-the-driver-in-the-terminal';

    public function test_a_sign_of_the_driver_keeps_its_chat_connected(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $this->withToken(self::TOKEN)->post(route('terminals.sign'))->assertNoContent();

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertTrue($chat->connected_until->isFuture());
    }

    public function test_a_question_the_user_left_in_the_terminal_ends_with_the_sign_that_says_so(): void
    {
        $chat = $this->askingChat();

        $this->signWith('a-terminal-token');
        $this->assertTrue($chat->fresh()->open_question->isDefined());

        $this->signWith('a-terminal-token', [TerminalSignRequest::ENDED_ASKING_HEADER => 'yes']);
        $this->assertTrue($chat->fresh()->open_question->isEmpty());
    }

    public function test_a_sign_that_names_a_screen_of_the_driver_shows_that_the_agent_needs_its_user(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->signWith(self::TOKEN, [TerminalSignRequest::SCREEN_QUESTION_HEADER => 'Accept the new terms? / No / Yes']);

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertSame('Accept the new terms? / No / Yes', $chat->open_question->get());
    }

    public function test_a_terminal_that_stands_as_at_its_last_sign_changes_nothing_in_its_chat(): void
    {
        $this->startedChat(self::TOKEN);
        $this->recordEvents();

        $this->signWith(self::TOKEN, self::olderFiles('always'));
        $this->signWith(self::TOKEN, self::olderFiles('always'));

        $this->assertRaisedTimes(TerminalUpdateChanged::class, 1);
    }

    public function test_a_sign_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.sign'))->assertUnauthorized();
    }

    public function test_the_answer_names_the_files_of_the_journal_until_the_setting_is_off(): void
    {
        $this->startedChat(self::TOKEN);

        $digest = $this->app->make(TerminalBundle::class)->digest();

        $this->signWith(self::TOKEN, self::olderFiles('always'))
            ->assertHeader(TerminalSignRequest::DIGEST_HEADER, $digest)
            ->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);

        $this->dispatch(new UpdateSettingCommand(TerminalUpdateOffer::SETTING, false));

        $this->signWith(self::TOKEN, self::olderFiles('always'))->assertHeaderMissing(TerminalSignRequest::DIGEST_HEADER);

        $this->signWith(self::TOKEN, self::waitsForRestart())->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);
    }

    public function test_a_terminal_whose_agent_rests_gets_the_code_to_start_again_with(): void
    {
        $chat = $this->chatOf($this->startedChat(self::TOKEN));

        $answer = $this->signWith(self::TOKEN, self::waitsForRestart())->headers->get(TerminalUpdateOffer::RESTART_HEADER);

        [$inboxId, $code] = explode(':', (string) $answer);

        $this->assertSame($chat->inbox_id, $inboxId);
        $this->assertSame(64, strlen($code));

        $this->signWith(self::TOKEN, self::waitsForRestart('ask'))
            ->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);
    }

    public function test_a_run_without_a_terminal_window_does_not_get_a_restart_code(): void
    {
        $parent = $this->startedParent();
        $this->dispatchedBy($parent);
        $start = $this->startsOf($parent)[0];

        $this->signWith($start->token, self::waitsForRestart())->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);
    }

    #[WritesRecords('a turn in a terminal, which only its program reports')]
    public function test_a_terminal_does_not_start_again_while_its_agent_works(): void
    {
        $chat = $this->chatOf($this->startedChat(self::TOKEN));

        DriverRun::query()->whereKey($chat->driver_run_id)->update(['is_in_turn' => true]);

        $this->signWith(self::TOKEN, self::waitsForRestart())->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);
    }

    #[WritesRecords('turns of a terminal that the program of the agent reports, with a process left in the background')]
    public function test_a_terminal_starts_again_at_the_first_moment_between_two_turns_while_a_process_runs(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $chat = $this->chatOf($run);

        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        $this->asActor($run->actorId, fn () => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('server', 'php artisan serve', ProcessType::Server)),
        ));

        DriverRun::query()->whereKey($chat->driver_run_id)->update(['is_in_turn' => true]);
        $this->signWith(self::TOKEN, self::waitsForRestart())->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);

        DriverRun::query()->whereKey($chat->driver_run_id)->update(['is_in_turn' => false]);
        $this->signWith(self::TOKEN, self::waitsForRestart())->assertHeader(TerminalUpdateOffer::RESTART_HEADER);
    }

    #[WritesRecords('turns of terminals that the programs of the agents report, one of them with a process')]
    public function test_children_at_work_hold_up_the_restart_as_they_end_with_the_terminal_and_a_server_does_not(): void
    {
        $parent = $this->startedParent();

        $this->domain(CurrentRun::class)->enter($parent->driverRun->asResource());
        $this->asActor($parent->agent_actor_id, fn () => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('server', 'php artisan serve', ProcessType::Server)),
        ));

        foreach (['first', 'second', 'third'] as $work) {
            $this->dispatchedBy($parent, ['read'], new CodexAccountProvider(), 'gpt-6-luna', $work);
        }

        $children = TerminalChat::query()->ofChildrenOf($parent->agent_actor_id)->connected()->pluck('driver_run_id');
        $this->assertCount(3, $children);

        DriverRun::query()->whereKey($children->all())->update(['is_in_turn' => true]);
        DriverRun::query()->whereKey($parent->driver_run_id)->update(['is_in_turn' => false]);

        $this->signWith('a-terminal-token', self::waitsForRestart())
            ->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);

        DriverRun::query()->whereKey($children->all())->update(['is_in_turn' => false]);

        $this->signWith('a-terminal-token', self::waitsForRestart())
            ->assertHeader(TerminalUpdateOffer::RESTART_HEADER);
    }

    public function test_a_process_that_ends_by_itself_holds_up_the_restart(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        $this->asActor($run->actorId, fn () => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('tests', 'php artisan test')),
        ));

        $this->signWith(self::TOKEN, self::waitsForRestart())->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);
    }

    public function test_a_command_in_the_background_holds_up_the_restart_until_it_ended_and_a_monitor_does_not(): void
    {
        $run = $this->startedClaudeChat();
        $monitor = ['id' => 'm1', 'type' => 'monitor', 'status' => 'running'];
        $shell = ['id' => 's1', 'type' => 'shell', 'status' => 'running'];

        $this->stopTurn($run, [$monitor, $shell]);
        $this->signWith('a-terminal-token', self::waitsForRestart())
            ->assertHeaderMissing(TerminalUpdateOffer::RESTART_HEADER);

        $this->stopTurn($run, [$monitor]);
        $this->signWith('a-terminal-token', self::waitsForRestart())->assertHeader(TerminalUpdateOffer::RESTART_HEADER);
    }

    /**
     * Has the driver of the run say that its turn stopped, with what still runs beside it.
     *
     * @param  DriverRunResource  $run
     * @param  list<array<string, string>>  $tasks
     */
    private function stopTurn(DriverRunResource $run, array $tasks): void
    {
        $stop = new HookProtocol()->callOf([
            'hook_event_name' => 'Stop',
            'session_id' => 'one',
            'background_tasks' => $tasks,
        ]);

        $this->dispatch(new RecordHookCallCommand(
            $run->id,
            $stop->withHookId((string) Str::ulid()),
            HookResponse::neutral(),
        ));
    }

    /**
     * The chat of the run.
     */
    private function chatOf(DriverRunResource $run): TerminalChat
    {
        return TerminalChat::query()->forRun($run->id)->sole();
    }
}
