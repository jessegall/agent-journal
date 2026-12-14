<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\RecordHookRefusal\RecordHookRefusalCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use Closure;
use Override;
use PhpOption\None;
use PhpOption\Option;
use RuntimeException;

#[EngineTest(SessionRunner::class)]
final class SessionRunnerTest extends EngineTestCase
{
    private const string REFUSED_STOP_TEXT = 'It has stopped.';

    public function test_a_turn_whose_program_fails_to_start_ends_its_run(): void
    {
        $failure = new RuntimeException('The program did not start.');

        $this->app->instance(ProgramLauncher::class, $this->launcherFailingWith($failure));

        $settings = new SessionSettings(PrintDriver::class, $this->accountId(), Model::Haiku, Effort::Low, '/work', 'inbox:chat');
        $actor = $this->actor();
        $caught = null;

        $this->recordEvents();

        try {
            $this->app->make(SessionRunner::class)->request($actor, $settings, 'Hello');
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

        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'inbox:chat');

        $reply = $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple');

        $texts = explode("\n\n", $reply->get());

        $this->assertSame([self::REFUSED_STOP_TEXT, 'apple'], $texts);
    }

    public function test_a_turn_stopped_while_its_program_starts_never_gets_the_prompt(): void
    {
        $recording = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));
        $stopRun = fn () => $this->dispatch(new StopDriverRunCommand(DriverRun::query()->sole()->id));

        $this->app->instance(ProgramLauncher::class, $this->launcherAfter($recording, $stopRun));

        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'inbox:chat');

        $reply = $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple');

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
        return new readonly class($recording, $work) implements ProgramLauncher
        {
            public function __construct(private RecordedProgram $recording, private Closure $work) {}

            #[Override]
            public function start(ProgramStartOptions $start): ProgramConnection
            {
                ($this->work)();

                return $this->recording->start($start);
            }

            #[Override]
            public function startTerminal(ProgramStartOptions $start): TerminalConnection
            {
                return $this->recording->startTerminal($start);
            }

            #[Override]
            public function agentContainerStartedAt(string $actorId): Option
            {
                return None::create();
            }

            #[Override]
            public function stopAgentContainer(string $actorId): void {}

            public function assertStartable(ProgramStartOptions $start): void {}
        };
    }

    /**
     * @param  string  $words
     * @return void
     */
    private function refuseStop(string $words): void
    {
        $runId = DriverRun::query()->firstOrFail()->id;
        $call = new HookCall(HookType::StopRequested->value, '', None::create(), ['last_assistant_message' => $words], ToolType::Other, None::create());

        $recorded = $this->dispatch(new RecordHookCallCommand($runId, $call));

        $this->dispatch(new RecordHookRefusalCommand($runId, $recorded->id, 'Later.'));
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

            public function assertStartable(ProgramStartOptions $start): void {}
        };
    }
}
