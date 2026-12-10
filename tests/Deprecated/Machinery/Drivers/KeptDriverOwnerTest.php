<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Drivers;

use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Deprecated\Drivers\KeptDriverOwner;
use App\Deprecated\Drivers\Secrets\SecretStreamMask;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\RemoveStoppingDrivers\RemoveStoppingDriversCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Commands\StopIdleDrivers\StopIdleDriversCommand;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Exceptions\DriverNotReady;
use App\Deprecated\Sessions\Jobs\StopIdleDriver;
use App\Deprecated\Sessions\Models\SessionDriver;
use App\Deprecated\Sessions\Models\SessionToken;
use App\Deprecated\Sessions\Models\SessionTurn;
use App\Deprecated\Sessions\TurnTokenFactory;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Docker\AgentContainerRecording;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * The driver owner runs a session's kept Claude Code, played from a real recording, in one container: two turns in one
 * provider, no second submit of a busy turn, an idle generation stopped at its deadline, a departing session's turn
 * interrupted, and a provider that goes away replaced by a new generation that resumes its session.
 */
#[TestsMachinery(KeptDriverOwner::class)]
#[TimeLimit(seconds: 20, reason: 'It starts a provider mock process and waits for it on a socket.')]
final class KeptDriverOwnerTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RECORDING = __DIR__.'/../../Fixtures/Drivers/claude-code-stream.jsonl';

    private const string THINKING_RECORDING = __DIR__.'/../../Fixtures/Drivers/claude-code-thinking.jsonl';

    private const string LOST_THREAD_RECORDING = __DIR__.'/../../Fixtures/Drivers/codex-app-server-lost-thread.jsonl';

    /**
     * The Codex thread the lost-thread recording was asked to resume.
     */
    private const string LOST_THREAD = '00000000-0000-4000-8000-000000000002';

    private const string CODEX = 'codex';

    private const string THINKING_PROMPT = 'A train leaves at 9:47 and the trip takes 2 hours 38 minutes. '
        .'Think it through step by step, then reply with only the arrival time.';

    /**
     * A sentence of the recorded thinking, written into the account's login so the owner masks it as a secret.
     */
    private const string ACCOUNT_SECRET = 'The user only wants the arrival time';

    private const string RESUMED_PROMPT = 'Which fruit word did you reply with first? Reply with that one word only.';

    private const string PROVIDER = __DIR__.'/../../Support/Drivers/provider-replay.php';

    /**
     * A container of another program that happens to carry a kept generation's name.
     */
    private const string FOREIGN_IMAGE = 'someone-elses-image';

    private const array FOREIGN_LABELS = ['journal.session' => 'another-session'];

    /**
     * The number of passes a turn is given to end.
     */
    private const int SETTLE_PASSES = 500;

    private string $stdioRoot;

    private string $accountsRoot;

    private string $recording = self::RECORDING;

    private AgentContainerRecording $docker;

    /**
     * The recorded generations the provider mock plays, one for each container Docker starts.
     *
     * @var list<string>
     */
    private array $recordedGenerations = ['first', 'resumed'];

    /**
     * @var resource|null
     */
    private $provider = null;

    /**
     * What happens while Docker starts a generation's container, after the provider mock is served.
     */
    private Closure|null $duringStart = null;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        // A Unix socket's path holds at most 108 bytes, so the stdio root stays short.
        $folder = sys_get_temp_dir().'/k'.Str::random(6);
        $this->stdioRoot = "{$folder}/s";
        $this->accountsRoot = "{$folder}/a";
        config([
            'journal.accounts.driver_stdio_root' => $this->stdioRoot,
            'journal.accounts.root' => $this->accountsRoot,
            'journal.files.root_folders.temporary' => "{$folder}/temporary",
        ]);
        $this->docker = new AgentContainerRecording(beforeStart: $this->startProvider(...));
        $this->docker->install();
    }

    protected function tearDown(): void
    {
        if ($this->provider !== null) {
            proc_terminate($this->provider);
            proc_close($this->provider);
        }

        parent::tearDown();
    }

    public function test_a_provider_that_refuses_to_resume_its_session_is_removed_and_its_session_is_kept_for_recovery(): void
    {
        $this->recording = self::LOST_THREAD_RECORDING;
        $this->recordedGenerations = ['lost'];
        $session = $this->journal->owner()->idleAgent('Writer')
            ->startSession('Writer', 'Writer', self::CODEX)
            ->sessionOf('Writer');
        $firstGeneration = (string) Str::uuid();
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, $firstGeneration));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, self::LOST_THREAD, $firstGeneration));
        $this->journal->asSystem(new StopSessionDriverCommand($session->id, $firstGeneration));
        $this->journal->asSystem(new RemoveStoppingDriversCommand());
        $owner = $this->app->make(KeptDriverOwner::class);
        $turn = $this->reservedTurn($session, 'Reply with exactly the word: apple');

        $this->assertThrows(fn () => $owner->submit($session->id, $turn->id), StartRefused::class);

        $driver = $session->driver()->firstOrFail();
        $this->assertSame([DriverLifecycle::Stopped, self::LOST_THREAD], [$driver->lifecycle, $driver->resume_id]);
        $this->assertSame([1, 1], [$this->docker->starts, $this->docker->removals]);
    }

    public function test_one_provider_takes_two_turns_and_a_busy_one_refuses_a_second_submit(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $first = $this->reservedTurn($session, 'Reply with exactly the word: apple');

        $taken = $owner->submit($session->id, $first->id);
        $this->confirm($session, $first, $taken->containerId, $taken->generation);
        $this->assertThrows(fn () => $owner->submit($session->id, $first->id), DriverNotReady::class);
        $this->settle($owner, $first);
        $second = $this->reservedTurn($session, 'Reply with exactly the word: banana');
        $again = $owner->submit($session->id, $second->id);
        $this->confirm($session, $second, $again->containerId, $again->generation);
        $this->settle($owner, $second);

        $driver = $session->driver()->firstOrFail();
        $argv = $this->argvOf($session, $taken->generation);
        $firstToken = $this->app->make(TurnTokenFactory::class)->make($first->refresh()->asResource());
        $this->assertSame(SessionToken::digestOf($firstToken), $session->refresh()->sessionToken?->token_hash);
        $this->assertSame([1, $taken->generation], [$this->docker->starts, $again->generation]);
        $this->assertSame(DriverLifecycle::Ready, $driver->lifecycle);
        $this->assertSame(['--session-id', $driver->resume_id], array_slice($argv, -2));
        $this->assertSame(
            [SessionTurnStatus::Exited, SessionTurnStatus::Exited],
            [$first->refresh()->status, $second->refresh()->status],
        );
    }

    public function test_a_turn_s_thinking_is_recorded_with_its_account_s_secrets_masked(): void
    {
        $this->recording = self::THINKING_RECORDING;
        $this->recordedGenerations = ['thinking'];
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->writeAccountSecret($session);
        $owner = $this->app->make(KeptDriverOwner::class);

        $this->runTurn($owner, $session, self::THINKING_PROMPT);

        $turn = $session->turns()->firstOrFail();
        $this->assertStringContainsString('12:25', $turn->thinking_text);
        $this->assertStringContainsString(SecretStreamMask::MASKED, $turn->thinking_text);
        $this->assertStringNotContainsString(self::ACCOUNT_SECRET, $turn->thinking_text);
        $this->assertSame(SessionTurnStatus::Exited, $turn->status);
    }

    public function test_an_idle_generation_takes_a_turn_until_its_deadline_and_stops_at_it(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $first = $this->reservedTurn($session, 'Reply with exactly the word: apple');
        $taken = $owner->submit($session->id, $first->id);
        $this->confirm($session, $first, $taken->containerId, $taken->generation);
        $this->settle($owner, $first);

        $this->travelTo($this->idleDueAt($session)->subSecond());
        $second = $this->reservedTurn($session, 'Reply with exactly the word: banana');
        $again = $owner->submit($session->id, $second->id);
        $this->confirm($session, $second, $again->containerId, $again->generation);
        $this->settle($owner, $second);
        $this->travelTo($this->idleDueAt($session));
        $owner->settleTurns();

        $this->assertSame([1, $taken->generation], [$this->docker->starts, $again->generation]);
        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
        $this->assertSame([1, 1], [$this->docker->stops, $this->docker->removals]);
    }

    public function test_a_stale_idle_stop_keeps_a_generation_that_took_a_turn_since_and_the_due_stop_removes_it(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $this->runTurn($owner, $session, 'Reply with exactly the word: apple');
        $staleStop = $this->lastIdleStop();
        $this->travelTo($this->idleDueAt($session)->subSecond());
        $this->runTurn($owner, $session, 'Reply with exactly the word: banana');
        $dueStop = $this->lastIdleStop();

        $this->travelTo(CarbonImmutable::parse($staleStop->idleDeadline));
        $this->app->call([$staleStop, 'handle']);
        $owner->settleTurns();
        $isKept = $this->isRunning($session);
        $removalsWhileKept = $this->docker->removals;
        $this->travelTo(CarbonImmutable::parse($dueStop->idleDeadline));
        $this->app->call([$dueStop, 'handle']);
        $owner->settleTurns();

        $this->assertSame([true, 0], [$isKept, $removalsWhileKept]);
        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
        $this->assertSame([1, 1], [$this->docker->starts, $this->docker->removals]);
    }

    public function test_a_turn_longer_than_the_idle_limit_keeps_its_generation_and_idles_from_its_end(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $turn = $this->reservedTurn($session, 'Reply with exactly the word: apple');
        $taken = $owner->submit($session->id, $turn->id);
        $this->confirm($session, $turn, $taken->containerId, $taken->generation);
        $readyStop = $this->lastIdleStop();

        $this->travel(16)->minutes();
        $this->app->call([$readyStop, 'handle']);
        $this->journal->asSystem(new StopIdleDriversCommand(), 'idle drivers');
        $this->settle($owner, $turn);

        $driver = $session->driver()->firstOrFail();
        $idleDueAt = CarbonImmutable::now()->addMinutes(SessionDriver::IDLE_MINUTE_LIMIT)->toIso8601String();
        $states = [$turn->refresh()->status, $driver->lifecycle];
        $this->assertSame([SessionTurnStatus::Exited, DriverLifecycle::Ready], $states);
        $this->assertSame($idleDueAt, $driver->idle_due_at?->toIso8601String());
        $this->assertSame([1, 0], [$this->docker->starts, $this->docker->removals]);
    }

    public function test_stopping_an_idle_agent_removes_its_generation_after_a_five_second_grace(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $this->runTurn($owner, $session, 'Reply with exactly the word: apple');

        $this->journal->asOwner(new StopAgentCommand($session->agent_id));
        $this->travel(2)->seconds();
        $owner->settleTurns();

        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
        $this->assertSame([1, [5]], [$this->docker->removals, $this->docker->stopGraceSeconds]);
    }

    public function test_an_agent_deleted_while_its_generation_starts_has_the_late_start_removed(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $turn = $this->reservedTurn($session, 'Reply with exactly the word: apple');
        $this->duringStart = fn () => $this->journal->asOwner(new DeleteAgentCommand($session->agent_id));

        $this->assertThrows(fn () => $owner->submit($session->id, $turn->id), DriverNotReady::class);
        $this->travel(2)->seconds();
        $owner->settleTurns();

        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
        $this->assertSame([1, 1], [$this->docker->starts, $this->docker->removals]);
    }

    public function test_a_stop_while_docker_is_unreachable_stays_on_record_until_a_later_removal_succeeds(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $this->runTurn($owner, $session, 'Reply with exactly the word: apple');
        $this->journal->asOwner(new StopAgentCommand($session->agent_id));

        $this->docker->isReachable = false;
        $this->travel(2)->seconds();
        $owner->settleTurns();
        $whileUnreachable = $session->driver()->firstOrFail()->lifecycle;
        $this->docker->isReachable = true;
        $this->travel(1)->seconds();
        $owner->settleTurns();
        $beforeRetry = $session->driver()->firstOrFail()->lifecycle;
        $this->travel(15)->seconds();
        $owner->settleTurns();

        $this->assertSame([DriverLifecycle::Stopping, DriverLifecycle::Stopping], [$whileUnreachable, $beforeRetry]);
        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
        $this->assertSame(1, $this->docker->removals);
    }

    public function test_a_container_under_the_generation_s_name_that_it_did_not_start_is_never_touched(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $this->runTurn($owner, $session, 'Reply with exactly the word: apple');
        $foreign = new ContainerStart(self::FOREIGN_IMAGE, self::FOREIGN_IMAGE, [], labels: self::FOREIGN_LABELS);

        $this->docker->existing($foreign);
        $this->journal->asOwner(new StopAgentCommand($session->agent_id));
        $this->travel(2)->seconds();
        $owner->settleTurns();

        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
        $this->assertSame([0, 0], [$this->docker->stops, $this->docker->removals]);
    }

    public function test_a_departing_session_s_running_turn_is_interrupted_and_its_generation_stops(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $this->runTurn($owner, $session, 'Reply with exactly the word: apple');
        $this->runTurn($owner, $session, 'Reply with exactly the word: banana');
        $counting = $this->reservedTurn($session, 'Count slowly from 1 to 200, one number per line.');
        $taken = $owner->submit($session->id, $counting->id);
        $this->confirm($session, $counting, $taken->containerId, $taken->generation);
        $owner->settleTurns();
        $isRunning = $counting->refresh()->status->isLive();

        $this->journal->asSystem(new RequestAgentSessionDepartureCommand($session->id));
        $this->travel(2)->seconds();
        $owner->settleTurns();

        $this->assertTrue($isRunning);
        $this->assertSame(SessionTurnStatus::Failed, $counting->refresh()->status);
        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
        $this->assertSame(1, $this->docker->removals);
    }

    public function test_a_provider_that_goes_away_stops_its_generation_and_the_next_turn_resumes_its_session(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $owner = $this->app->make(KeptDriverOwner::class);
        $first = $this->reservedTurn($session, 'Reply with exactly the word: apple');
        $taken = $owner->submit($session->id, $first->id);
        $this->confirm($session, $first, $taken->containerId, $taken->generation);
        $this->settle($owner, $first);

        proc_terminate($this->provider);
        $this->settleUntilStopped($owner, $session);
        $isStopped = $session->driver()->firstOrFail()->lifecycle === DriverLifecycle::Stopped;
        $resumeId = $session->driver()->firstOrFail()->resume_id;
        $next = $this->reservedTurn($session, self::RESUMED_PROMPT);
        $resumed = $owner->submit($session->id, $next->id);
        $this->confirm($session, $next, $resumed->containerId, $resumed->generation);
        $this->settle($owner, $next);

        $this->assertTrue($isStopped);
        $this->assertNotSame($taken->generation, $resumed->generation);
        $this->assertSame(['--resume', $resumeId], array_slice($this->argvOf($session, $resumed->generation), -2));
        $this->assertSame(SessionTurnStatus::Exited, $next->refresh()->status);
    }

    /**
     * The driver class the journal runs, with Claude Code replaced by one that takes kept turns.
     */
    /**
     * Writes a login file into the folder of the account the session runs on, holding the secret.
     */
    private function writeAccountSecret(AgentSession $session): void
    {
        $folder = "{$this->accountsRoot}/{$session->account_id}";
        mkdir($folder, 0700, true);
        file_put_contents("{$folder}/api-key", self::ACCOUNT_SECRET);
    }

    /**
     * Starts the provider mock on the socket of the generation the owner just made, as Docker starts the container.
     */
    private function startProvider(): void
    {
        $folders = array_filter(glob("{$this->stdioRoot}/*/*", GLOB_ONLYDIR), self::isUnserved(...));
        $socket = reset($folders).'/stdio.sock';
        $generation = array_shift($this->recordedGenerations);
        $command = [PHP_BINARY, self::PROVIDER, $socket, $this->recording, $generation];
        $pipes = [];
        $this->provider = proc_open($command, [], $pipes);

        if ($this->duringStart !== null) {
            ($this->duringStart)();
        }
    }

    private static function isUnserved(string $folder): bool
    {
        return ! file_exists("{$folder}/stdio.sock");
    }

    /**
     * The provider command the generation's stdio folder holds.
     *
     * @return list<string>
     */
    private function argvOf(AgentSession $session, string $generation): array
    {
        $file = "{$this->stdioRoot}/{$session->id}/{$generation}/argv.json";

        return json_decode((string) file_get_contents($file), true);
    }

    /**
     * Runs one whole turn of the session's kept driver.
     */
    private function runTurn(KeptDriverOwner $owner, AgentSession $session, string $prompt): void
    {
        $turn = $this->reservedTurn($session, $prompt);
        $taken = $owner->submit($session->id, $turn->id);
        $this->confirm($session, $turn, $taken->containerId, $taken->generation);
        $this->settle($owner, $turn);
    }

    /**
     * The idle stop the journal queued last, for the deadline the driver started idling towards.
     */
    private function lastIdleStop(): StopIdleDriver
    {
        return Queue::pushed(StopIdleDriver::class)->last();
    }

    private function idleDueAt(AgentSession $session): CarbonImmutable
    {
        return $session->driver()->firstOrFail()->idle_due_at;
    }

    private function reservedTurn(AgentSession $session, string $prompt): SessionTurn
    {
        $request = TurnRequest::forSession($session, $prompt, []);
        $this->journal->asSystem(new StartTurnCommand($request));

        return $session->turns()->findOrFail($request->id);
    }

    /**
     * Confirms the turn's start as the dispatcher does once the owner took it.
     */
    private function confirm(AgentSession $session, SessionTurn $turn, string $containerId, string $generation): void
    {
        $this->journal->asSystem(new ConfirmTurnStartCommand($session->id, $turn->id, $containerId, $generation));
    }

    /**
     * Lets the owner read its providers until the turn ends.
     */
    private function settle(KeptDriverOwner $owner, SessionTurn $turn): void
    {
        for ($pass = 0; $pass < self::SETTLE_PASSES && $turn->refresh()->status->isLive(); $pass++) {
            $owner->settleTurns();
        }
    }

    /**
     * Lets the owner read its providers until it stopped the session's generation.
     */
    private function settleUntilStopped(KeptDriverOwner $owner, AgentSession $session): void
    {
        for ($pass = 0; $pass < self::SETTLE_PASSES && $this->isRunning($session); $pass++) {
            $owner->settleTurns();
        }
    }

    private function isRunning(AgentSession $session): bool
    {
        return $session->driver()->firstOrFail()->lifecycle->isRunning();
    }
}
