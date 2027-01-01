<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Exceptions\SessionNotResumed;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Contracts\SessionRunner;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Events\AgentSessionLost;
use App\Engine\Sessions\Exceptions\TurnFailed;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\SessionFetcher;
use App\Engine\Sessions\SessionSettings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(SessionFetcher::class)]
final class SessionFetcherTest extends EngineTestCase
{
    private const string SESSION_ID = '0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b';

    /**
     * The recording of a driver that finds no conversation, and that of one that answers.
     */
    private const string MISSING = 'claude-stream-json-missing-session.jsonl';

    private const string ANSWERING = 'claude-stream-json-effort-low.jsonl';

    /**
     * The arguments of a start that opens a conversation, and those of one that takes it up.
     */
    private const string OPENING = '\"--session-id\", \"00000000-0000-4000-8000-000000000001\"';

    private const string RESUMING = '\"--resume\", \"'.self::SESSION_ID.'\", \"--allow-account-switch\"';

    /**
     * How the container ends that finds the conversation in no account.
     */
    private const int NOWHERE = 3;

    private Actor $agent;

    private string $accountId;

    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = $this->actor();
        $this->accountId = $this->accountId();
        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
    }

    public function test_a_turn_on_another_account_takes_the_conversation_along_once(): void
    {
        $this->recordSession(
            $this->agent,
            StreamJsonDriver::class,
            self::SESSION_ID,
            accountId: new Some($this->accountId()),
        );

        $driver = $this->driverPlaying(self::resuming(self::ANSWERING));

        $this->assertSame(['apple'], $this->answer()->get()->texts);
        $this->assertContains('--resume', $driver->starts[0]->arguments);
        $this->assertSame(1, $this->fetchCount());
        $this->assertSame($this->accountId, AgentSession::query()->sole()->account_id->get());
    }

    public function test_a_turn_on_the_same_account_looks_for_nothing(): void
    {
        $this->recordSession(
            $this->agent,
            StreamJsonDriver::class,
            self::SESSION_ID,
            accountId: new Some($this->accountId),
        );

        $this->driverPlaying(self::resuming(self::ANSWERING));

        $this->assertSame(['apple'], $this->answer()->get()->texts);
        $this->assertSame(0, $this->fetchCount());
    }

    public function test_a_conversation_no_account_has_any_more_gives_way_to_a_new_one_with_the_same_message(): void
    {
        $this->recordSession($this->agent, StreamJsonDriver::class, self::SESSION_ID);
        $this->recordEvents();

        $this->docker->exitCode = self::NOWHERE;

        $driver = $this->driverPlaying(self::textOf(self::ANSWERING));

        $this->assertSame(['apple'], $this->answer()->get()->texts);
        $this->assertNotContains('--resume', $driver->starts[0]->arguments);
        $this->assertNotSame(self::SESSION_ID, AgentSession::query()->sole()->provider_session_id);

        $this->assertRaised(
            AgentSessionLost::class,
            fn (AgentSessionLost $lost): bool => $lost->actorId === $this->agent->actorId(),
        );
    }

    public function test_a_driver_that_does_not_find_it_after_all_gets_the_message_in_a_new_conversation(): void
    {
        $this->recordSession(
            $this->agent,
            StreamJsonDriver::class,
            self::SESSION_ID,
            accountId: new Some($this->accountId),
        );

        $this->docker->exitCode = self::NOWHERE;

        $driver = $this->driverPlaying(self::textOf(self::MISSING), self::textOf(self::ANSWERING));

        $this->assertSame(['apple'], $this->answer()->get()->texts);
        $this->assertCount(2, $driver->starts);
    }

    public function test_a_conversation_that_is_there_but_not_taken_up_is_kept_and_told(): void
    {
        $this->recordSession(
            $this->agent,
            StreamJsonDriver::class,
            self::SESSION_ID,
            accountId: new Some($this->accountId),
        );

        $this->driverPlaying(self::textOf(self::MISSING), self::textOf(self::MISSING));
        Log::spy();

        $this->assertThrows($this->answer(...), SessionNotResumed::class);
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context): bool => str_contains($context['reason'], 'No conversation'))
            ->twice();
        $this->assertSame(self::SESSION_ID, AgentSession::query()->sole()->provider_session_id);
    }

    public function test_a_refused_conversation_is_taken_up_again_once_every_open_driver_is_ended(): void
    {
        $this->recordSession(
            $this->agent,
            StreamJsonDriver::class,
            self::SESSION_ID,
            accountId: new Some($this->accountId),
        );

        $driver = $this->driverPlaying(self::textOf(self::MISSING), self::resuming(self::ANSWERING));

        $this->assertSame(['apple'], $this->answer()->get()->texts);
        $this->assertSame([1], $driver->startsBeforeEnding);
        $this->assertContains('--resume', $driver->starts[1]->arguments);
        $this->assertSame(self::SESSION_ID, AgentSession::query()->sole()->provider_session_id);
    }

    public function test_a_turn_the_driver_ends_as_failed_is_told_in_its_own_words(): void
    {
        $failure = json_encode([
            'type' => 'result',
            'is_error' => true,
            'result' => 'You are out of tokens.',
        ], JSON_THROW_ON_ERROR);

        $lines = explode("\n", trim(self::textOf(self::ANSWERING)));
        $failing = array_filter($lines, static fn (string $line): bool => ! str_contains($line, '\"type\": \"result\"'));

        $this->driverPlaying(implode("\n", [
            ...$failing,
            json_encode([
                'direction' => 'out',
                'generation' => 'first',
                'line' => $failure,
            ], JSON_THROW_ON_ERROR),
        ]));

        try {
            $this->answer();

            $this->fail('The turn was taken for a good one.');
        } catch (TurnFailed $failed) {
            $this->assertSame('You are out of tokens.', $failed->words->get());
        }
    }

    /**
     * What the agent answers in one turn.
     *
     * @return Option<TurnReply>
     */
    private function answer(): Option
    {
        $settings = new SessionSettings(
            StreamJsonDriver::class,
            $this->accountId,
            Model::Haiku,
            Effort::Low,
            WorkingFolderReader::SCRATCH_FOLDER,
            'chat',
        );

        return $this->app->make(SessionRunner::class)->request(
            $this->agent,
            $settings,
            'Reply with exactly the word: apple',
            PromptDelivery::unfollowed(),
        );
    }

    /**
     * How many times the accounts were searched for a conversation.
     */
    private function fetchCount(): int
    {
        $isFetch = static fn (ContainerStart $start): bool => $start->environment->has('SESSION_ID');

        return count(array_filter($this->docker->startedContainers, $isFetch));
    }

    /**
     * The driver that plays the recordings after each other, one for each start.
     */
    private function driverPlaying(string ...$recordings): RecordedDriver
    {
        $path = storage_path('framework/testing/'.uniqid('recording-').'.jsonl');
        $lines = [];

        foreach ($recordings as $place => $recording) {
            $lines[] = preg_replace('/"generation": ?"[a-z]+"/', "\"generation\": \"start {$place}\"", trim($recording));
        }

        File::put($path, implode("\n", $lines));

        $driver = RecordedDriver::fromFile($path);

        File::delete($path);

        $this->app->instance(DriverLauncher::class, $driver);

        return $driver;
    }

    /**
     * The recording of a driver that takes up the conversation of the test in place of opening one.
     */
    private static function resuming(string $file): string
    {
        return str_replace(self::OPENING, self::RESUMING, self::textOf($file));
    }

    /**
     * @param  string  $file
     * @return string
     */
    private static function textOf(string $file): string
    {
        return File::get(base_path("tests/Recordings/Drivers/{$file}"));
    }
}
