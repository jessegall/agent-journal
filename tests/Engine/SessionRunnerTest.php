<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use App\Engine\Testing\WorkingLauncher;
use Closure;
use Override;
use RuntimeException;
use Tests\Drivers\CountedDelivery;

#[EngineTest(SessionRunner::class)]
final class SessionRunnerTest extends EngineTestCase
{
    /**
     * The refused stop text.
     */
    private const string REFUSED_STOP_TEXT = 'It has stopped.';

    public function test_a_turn_whose_program_fails_to_start_ends_its_run(): void
    {
        $failure = new RuntimeException('The program did not start.');

        $this->app->instance(ProgramLauncher::class, $this->launcherFailingWith($failure));

        $settings = new SessionSettings(PrintDriver::class, $this->accountId(), Model::Haiku, Effort::Low, '/work', 'chat');
        $actor = $this->actor();
        $caught = null;

        $this->recordEvents();

        try {
            $this->app->make(SessionRunner::class)->request($actor, $settings, 'Hello', PromptDelivery::unfollowed());
        } catch (RuntimeException $thrown) {
            $caught = $thrown;
        }

        $this->assertSame($failure, $caught);
        $this->assertRaised(DriverRunEnded::class);
    }

    public function test_the_reply_of_a_turn_holds_what_the_agent_wrote_at_a_refused_stop(): void
    {
        $recording = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(ProgramLauncher::class, $this->launcherRefusingStops($recording, [
            self::REFUSED_STOP_TEXT,
            self::REFUSED_STOP_TEXT,
            '',
        ]));

        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');

        $counted = new CountedDelivery();
        $reply = $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', $counted->delivery());

        $texts = explode("\n\n", $reply->get()->text);

        $this->assertSame(['begin', 'taken'], $counted->moments);
        $this->assertSame([self::REFUSED_STOP_TEXT, 'apple'], $texts);
        $this->assertSame('inbox:chat', $reply->get()->origin->subject);
    }

    public function test_the_tokens_of_a_turn_are_added_to_its_accounts_week(): void
    {
        $recording = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(ProgramLauncher::class, $this->launcherAfter($recording, static fn (): null => null));

        $accountId = $this->accountId();
        $settings = new SessionSettings(StreamJsonDriver::class, $accountId, Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');

        $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $account = Account::query()->findOrFail($accountId);

        $this->assertSame(18818, $account->currentWeekTokens());
        $this->assertSame(2, DriverRun::query()->sole()->context_percent->get());
        $this->assertSame('Max', $account->subscription->get());
        $this->assertSame(99, $account->usage_limits->toCollection()->sole()->usedPercent);
    }

    public function test_a_turn_stopped_while_its_program_starts_never_gets_the_prompt(): void
    {
        $recording = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));
        $stopRun = fn () => $this->dispatch(new StopDriverRunCommand(DriverRun::query()->sole()->id));

        $this->app->instance(ProgramLauncher::class, $this->launcherAfter($recording, $stopRun));

        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');

        $counted = new CountedDelivery();
        $reply = $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', $counted->delivery());

        $this->assertSame([], $counted->moments);
        $this->assertTrue($reply->isEmpty());
        $this->assertDatabaseCount('agent_sessions', 0);
    }

    /**
     * A launcher that plays the recording after the run's agent wanted to stop with each of the words and was refused.
     *
     * @param  RecordedProgram  $recording
     * @param  list<string>  $words
     * @return ProgramLauncher
     */
    private function launcherRefusingStops(RecordedProgram $recording, array $words): ProgramLauncher
    {
        return $this->launcherAfter($recording, fn () => array_map($this->refuseStop(...), $words));
    }

    /**
     * A launcher that does the work as the program starts, and then plays the recording.
     */
    private function launcherAfter(RecordedProgram $recording, Closure $work): ProgramLauncher
    {
        return new WorkingLauncher($recording, $work);
    }

    /**
     * @param  string  $words
     * @return void
     */
    private function refuseStop(string $words): void
    {
        $runId = DriverRun::query()->firstOrFail()->id;
        $call = new HookCall(HookType::StopRequested->value, ['last_assistant_message' => $words], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $response = new HookResponse(HookDecision::Deny, new Some('Later.'));

        $this->dispatch(new RecordHookCallCommand($runId, $call, $response));
    }

    /**
     * @param  RuntimeException  $failure
     * @return ProgramLauncher
     */
    private function launcherFailingWith(RuntimeException $failure): ProgramLauncher
    {
        return new readonly class($failure) implements ProgramLauncher
        {
            public function __construct(private RuntimeException $failure) {}

            #[Override]
            public function start(ProgramStartOptions $start): ProgramConnection
            {
                throw $this->failure;
            }

            #[Override]
            public function startTerminal(ProgramStartOptions $start): TerminalConnection
            {
                throw $this->failure;
            }

            #[Override]
            public function agentContainerStartedAt(string $actorId): Option
            {
                return None::create();
            }

            #[Override]
            public function stopAgentContainer(string $actorId): void {}

            #[Override]
            public function assertStartable(ProgramStartOptions $start): void {}

            #[Override]
            public function programImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
            {
                return None::create();
            }
        };
    }
}
