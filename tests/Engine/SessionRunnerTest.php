<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\RelayDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Exceptions\TurnBrokenOff;
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\GitIdentityReader;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\States\Enums\HookType;
use App\Models\User;
use Closure;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Drivers\Codex\RefusedRequestRecording;
use Tests\Drivers\ContainerRecordedLauncher;
use Tests\Drivers\CountedDelivery;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Dto\RecordedLine;
use Tests\Support\RecordedDriver;
use Tests\Support\WorkingLauncher;

#[TestSubject(SessionRunner::class)]
final class SessionRunnerTest extends AgentContainerTestCase
{
    use SeedsAccounts;

    private const string REFUSED_STOP_TEXT = 'It has stopped.';

    /**
     * @param  class-string<Driver>  $driver
     * @param  DriverModel  $model
     * @param  DriverEffort  $effort
     * @param  string  $recordingFile
     * @return void
     */
    #[TestWith([StreamJsonDriver::class, Model::Haiku, Effort::Low, 'claude-stream-json-published-instructions.jsonl'])]
    #[TestWith([
        AppServerDriver::class,
        Codex\Model::Luna,
        Codex\Effort::High,
        'codex-app-server-published-instructions.jsonl',
    ])]
    public function test_a_second_turn_replies_in_the_same_container_while_its_server_runs(
        string $driver,
        DriverModel $model,
        DriverEffort $effort,
        string $recordingFile,
    ): void {
        $actor = $this->actor();
        $provider = $this->app->make(AccountProviderRegistry::class)->ofDriver($driver);
        $accountId = $this->heldAccount($provider, 'Agent');
        $settings = new SessionSettings(
            $driver,
            $accountId,
            $model,
            $effort,
            WorkingFolderReader::SCRATCH_FOLDER,
            'chat',
        );
        $path = base_path("tests/Recordings/Drivers/{$recordingFile}");
        $recording = RecordedDriver::fromFile($path);
        $containers = $this->app->make(DockerDriverLauncher::class);
        $launcher = new ContainerRecordedLauncher($containers, $recording, static function (): void {});
        $this->app->instance(DriverLauncher::class, $launcher);

        $runner = $this->app->make(SessionRunner::class);
        $delivery = PromptDelivery::begunBy($this->startBackgroundServer(...));
        $runner->request($actor, $settings, 'Reply with exactly the word: apple', $delivery);
        $processes = $this->app->make(ProcessReader::class);
        $this->assertCount(1, $processes->startedInBackgroundOf($actor->actorId()));

        $steps = $runner->stepsOf($actor, $settings);
        $prompt = 'Which fruit word did you reply with first? Reply with that one word only.';
        $reply = $runner->request($actor, $settings, $prompt, PromptDelivery::unfollowed());

        $this->assertSame([StartStep::StartDriver, StartStep::ReadPrompt, StartStep::WaitForProvider], $steps);
        $this->assertSame('apple', $reply->get()->closingWords->get());
        $this->assertCount(1, $this->docker->startedContainers);
        $this->assertSame([], $this->docker->removedContainers);
        $this->assertCount(1, $processes->startedInBackgroundOf($actor->actorId()));
    }

    public function test_a_turn_whose_driver_fails_to_start_ends_its_run(): void
    {
        $failure = new RuntimeException('The driver did not start.');

        $this->app->instance(DriverLauncher::class, $this->launcherFailingWith($failure));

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

    public function test_a_turn_on_a_driver_of_another_provider_or_of_a_terminal_starts_no_run_and_no_driver(): void
    {
        $recording = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(DriverLauncher::class, $recording);

        $actor = $this->actor();
        $accountId = $this->accountId();
        $runner = $this->app->make(SessionRunner::class);

        foreach ([AppServerDriver::class, RelayDriver::class] as $driver) {
            $settings = new SessionSettings($driver, $accountId, Model::Haiku, Effort::Low, '/work', 'chat');

            $this->assertThrows(
                fn () => $runner->request($actor, $settings, 'Hello', PromptDelivery::unfollowed()),
                DomainRefusal::class,
            );
        }

        $this->assertSame([], $recording->starts);
        $this->assertDatabaseCount('driver_runs', 0);
    }

    public function test_the_reply_of_a_turn_holds_what_the_agent_wrote_at_a_refused_stop(): void
    {
        $recording = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $launcherRefusingStops = $this->launcherRefusingStops($recording, [
            self::REFUSED_STOP_TEXT,
            self::REFUSED_STOP_TEXT,
            '',
        ]);

        $this->app->instance(DriverLauncher::class, $launcherRefusingStops);

        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');

        $counted = new CountedDelivery();
        $reply = $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', $counted->delivery());

        $this->assertSame(['begin', 'taken'], $counted->moments);
        $this->assertSame(['apple', self::REFUSED_STOP_TEXT], $reply->get()->texts);
        $this->assertSame('inbox:chat', $reply->get()->origin->subject);
    }

    public function test_the_tokens_of_a_turn_are_added_to_its_accounts_week(): void
    {
        $recording = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(DriverLauncher::class, $this->launcherAfter($recording, static fn (): null => null));

        $accountId = $this->accountId();
        $settings = new SessionSettings(StreamJsonDriver::class, $accountId, Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');

        $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $account = Account::query()->findOrFail($accountId);

        $this->assertSame(18818, $account->currentWeekTokens());
        // Counted from the size Claude was started with, not from the window of its model, of which it is 1 percent.
        $this->assertSame(4, DriverRun::query()->sole()->context_percent->get());
        $this->assertSame('Max', $account->subscription->get());
        $this->assertSame(99, $account->usage_limits->toCollection()->sole()->usedPercent);
    }

    public function test_a_limit_the_driver_reports_in_a_turn_that_fails_is_kept_with_its_account(): void
    {
        $failing = $this->launcherAfter(self::failingRecording(), static fn (): null => null);

        $this->app->instance(DriverLauncher::class, $failing);

        $accountId = $this->accountId();
        $folder = WorkingFolderReader::SCRATCH_FOLDER;
        $settings = new SessionSettings(StreamJsonDriver::class, $accountId, Model::Haiku, Effort::Low, $folder, 'chat');
        $prompt = 'Reply with exactly the word: apple';

        $this->assertThrows(
            fn () => $this->app->make(SessionRunner::class)
                ->request($this->actor(), $settings, $prompt, PromptDelivery::unfollowed()),
            TurnFailed::class,
        );

        $limits = Account::query()->findOrFail($accountId)->usage_limits;

        $this->assertSame(99, $limits->toCollection()->sole()->usedPercent);
        $this->assertTrue(DriverRun::query()->sole()->has_failed);
    }

    #[TestWith(['thread'])]
    #[TestWith(['turn'])]
    public function test_a_request_codex_refuses_for_the_sign_in_marks_the_account_and_fails_the_turn(
        string $request,
    ): void {
        $recording = RefusedRequestRecording::refusing($request, 'workspace routing discovery unauthorized (401)');

        $this->app->instance(DriverLauncher::class, $this->launcherAfter($recording, static fn (): null => null));

        $accountId = $this->codexAccount('Work');
        $folder = WorkingFolderReader::SCRATCH_FOLDER;
        $settings = new SessionSettings(AppServerDriver::class, $accountId, Codex\Model::Luna, Codex\Effort::High, $folder, 'chat');
        $refused = new None();

        try {
            $this->app->make(SessionRunner::class)
                ->request($this->actor(), $settings, 'Reply with exactly the word: apple', PromptDelivery::unfollowed());
        } catch (TurnFailed $failed) {
            $refused = $failed->refusedAccountId;
        }

        $this->assertSame($accountId, $refused->get());
        $this->assertTrue(Account::query()->findOrFail($accountId)->sign_in_refused_at->isDefined());
        $this->assertTrue(DriverRun::query()->sole()->has_failed);
    }

    public function test_a_run_refused_after_somebody_signed_in_again_leaves_the_account_usable(): void
    {
        $recording = RefusedRequestRecording::refusing('turn', 'workspace routing discovery unauthorized (401)');
        $accountId = $this->codexAccount('Work');
        $logins = $this->app->make(LoginFileWriter::class);
        $signInAgain = static fn () => $logins->write($accountId, new CodexAccountProvider(), '{"token":"a-new"}');

        $this->app->instance(DriverLauncher::class, $this->launcherAfter($recording, $signInAgain));

        $folder = WorkingFolderReader::SCRATCH_FOLDER;
        $settings = new SessionSettings(AppServerDriver::class, $accountId, Codex\Model::Luna, Codex\Effort::High, $folder, 'chat');

        $this->assertThrows(
            fn () => $this->app->make(SessionRunner::class)
                ->request($this->actor(), $settings, 'Reply with exactly the word: apple', PromptDelivery::unfollowed()),
            TurnFailed::class,
        );

        $this->assertTrue(Account::query()->findOrFail($accountId)->sign_in_refused_at->isEmpty());
    }

    /**
     * The recorded turn of Claude as it goes when the turn fails at its end.
     */
    private static function failingRecording(): RecordedDriver
    {
        $path = base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl');
        $lines = [];

        foreach (File::lines($path)->filter() as $text) {
            $entry = json_decode($text, true);
            $message = json_decode($entry['line'], true);

            if (data_get($message, 'type') === 'result') {
                $entry['line'] = json_encode([...$message, 'is_error' => true]);
            }

            $lines[] = RecordedLine::ofJson(json_encode($entry));
        }

        return new RecordedDriver($lines);
    }

    #[TestWith([600_000, '600000'])]
    #[TestWith([0, '400000'])]
    public function test_claude_starts_with_the_size_of_its_context_and_its_hooks_name_the_same_one(int $chosen, string $size): void
    {
        $recording = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(DriverLauncher::class, $recording);

        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat', compactWindow: $chosen);

        $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $environment = $recording->starts[0]->environment;

        $this->assertSame($size, $environment->valueOf('CLAUDE_CODE_AUTO_COMPACT_WINDOW')->get());
        $this->assertSame($size, $environment->valueOf(SessionRunner::CONTEXT_WINDOW_VARIABLE)->get());
    }

    public function test_an_agent_commits_under_the_name_of_the_user_of_its_account(): void
    {
        $recording = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(DriverLauncher::class, $recording);

        $accountId = $this->accountId();
        $settings = new SessionSettings(StreamJsonDriver::class, $accountId, Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');

        $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $user = User::query()->findOrFail(Account::query()->findOrFail($accountId)->owner_actor_id);
        $environment = $recording->starts[0]->environment;

        $this->assertSame($user->name, $environment->valueOf(GitIdentityReader::NAME_VARIABLE)->get());
        $this->assertSame($user->email, $environment->valueOf(GitIdentityReader::EMAIL_VARIABLE)->get());
    }

    public function test_a_turn_stopped_while_its_driver_starts_never_gets_the_prompt(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());
        $recording = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));
        $stopRun = fn () => $this->dispatch(new StopDriverRunCommand(DriverRun::query()->sole()->id));

        $this->app->instance(DriverLauncher::class, $this->launcherAfter($recording, $stopRun));

        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');

        $counted = new CountedDelivery();
        $reply = $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', $counted->delivery());

        $this->assertSame([], $counted->moments);
        $this->assertTrue($reply->isEmpty());
        $this->assertDatabaseCount('agent_sessions', 0);
    }

    public function test_a_turn_that_an_error_ends_after_the_driver_took_the_prompt_is_cut_off(): void
    {
        $recording = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));

        $this->app->instance(DriverLauncher::class, $recording);

        $error = new RuntimeException('The database went away.');
        $delivery = new PromptDelivery(
            static fn (): null => null,
            static fn (): never => throw $error,
            static fn (): null => null,
        );
        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, WorkingFolderReader::SCRATCH_FOLDER, 'chat');
        $caught = null;

        try {
            $this->app->make(SessionRunner::class)->request($this->actor(), $settings, 'Reply with exactly the word: apple', $delivery);
        } catch (TurnBrokenOff $broken) {
            $caught = $broken->getPrevious();
        }

        $this->assertSame($error, $caught);
        $this->assertTrue(DriverRun::query()->sole()->is_to_go_on);
    }

    /**
     * Starts a server in the active turn and records that its process started.
     */
    private function startBackgroundServer(): void
    {
        $run = DriverRun::query()->notEnded()->sole()->asResource();
        $data = CreateBackgroundProcessData::new('Server', 'npm start', ProcessType::Server);
        $command = new CreateBackgroundProcessCommand($data);

        $this->app->make(CurrentRun::class)->enter($run);

        $server = $this->dispatch($command);

        $this->markStarted($server);
    }

    /**
     * A launcher that plays the recording after the run's agent wanted to stop with each of the words and was refused.
     *
     * @param  RecordedDriver  $recording
     * @param  list<string>  $words
     * @return DriverLauncher
     */
    private function launcherRefusingStops(RecordedDriver $recording, array $words): DriverLauncher
    {
        return $this->launcherAfter($recording, fn () => array_map($this->refuseStop(...), $words));
    }

    /**
     * A launcher that does the work as the driver starts, and then plays the recording.
     */
    private function launcherAfter(RecordedDriver $recording, Closure $work): DriverLauncher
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
     * @return DriverLauncher
     */
    private function launcherFailingWith(RuntimeException $failure): DriverLauncher
    {
        return new readonly class($failure) implements DriverLauncher
        {
            public function __construct(private RuntimeException $failure) {}

            #[Override]
            public function start(DriverProcessOptions $start): DriverConnection
            {
                throw $this->failure;
            }

            #[Override]
            public function startTerminal(DriverProcessOptions $start): TerminalConnection
            {
                throw $this->failure;
            }

            #[Override]
            public function endOpenDrivers(string $actorId): void {}

            #[Override]
            public function isAgentContainerAtWork(string $actorId): bool
            {
                return false;
            }

            #[Override]
            public function stopAgentContainer(string $actorId): void {}

            #[Override]
            public function stepsOf(DriverProcessOptions $start): array
            {
                return [];
            }

            #[Override]
            public function assertImageReady(AccountProvider $provider): void {}

            #[Override]
            public function driverImageFor(
                Actor $actor,
                AccountProvider $provider,
                Option $session = new None(),
            ): Option {
                return None::create();
            }
        };
    }
}
