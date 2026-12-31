<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\CompactionWindowReader;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;

/**
 * An agent must write down what it still has to know before its context is compacted, whatever driver it works on. So the
 * hooks of each driver say how many tokens the context holds and at how many it is full, by the scripts it really runs.
 */
#[TestSubject(Driver::class)]
final class ContextReportTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The size of the context in these tests, which no model and no setting has by itself.
     */
    private const int SIZE = 700_000;

    /**
     * The drivers that need no report: they run a child agent of the driver itself, which has no memories of its own.
     */
    private const array WITHOUT_MEMORIES = ['claude.native', 'codex.native'];

    /**
     * The drivers whose user chooses the size in the driver, which its status line passes on.
     */
    private const array SIZED_BY_THEIR_USER = [Claude\TerminalDriver::class];

    private string $folder;

    private MockServer|null $mockJournal = null;

    #[Override]
    protected function tearDown(): void
    {
        $this->mockJournal?->stop();

        $this->mockJournal = null;

        parent::tearDown();
    }

    public function test_no_driver_is_added_without_a_case_below(): void
    {
        $covered = [
            Claude\StreamJsonDriver::key(),
            Claude\PrintDriver::key(),
            Claude\TerminalDriver::key(),
            Claude\RelayDriver::key(),
            Codex\AppServerDriver::key(),
            Codex\ExecDriver::key(),
            Codex\TerminalDriver::key(),
            Codex\RelayDriver::key(),
            ...self::WITHOUT_MEMORIES,
        ];

        $this->assertEqualsCanonicalizing($covered, $this->app->make(DriverRegistry::class)->keys());
    }

    #[TestWith([Codex\ExecDriver::class])]
    #[TestWith([Codex\RelayDriver::class])]
    #[TestWith([Claude\PrintDriver::class])]
    #[TestWith([Claude\RelayDriver::class])]
    #[TestWith([Codex\TerminalDriver::class])]
    #[TestWith([Claude\TerminalDriver::class])]
    #[TestWith([Codex\AppServerDriver::class])]
    #[TestWith([Claude\StreamJsonDriver::class])]
    public function test_an_agent_on_this_driver_is_reminded_at_each_mark_before_its_context_is_full(string $driver): void
    {
        $this->folder = sys_get_temp_dir().'/context-report-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);

        $this->actor();

        $agent = $this->agentActor();
        $reminders = [];

        foreach ([49, 50, 79, 80, 89, 90] as $percent) {
            $payload = $this->payloadOf($driver, intdiv(self::SIZE * $percent, 100));

            $this->assertSame(intdiv(self::SIZE * $percent, 100), $payload['journal_context_tokens']);
            $this->assertSame(self::SIZE, $payload['journal_context_window']);

            if (str_contains($this->contextFor($agent, $payload), "{$percent}% full")) {
                $reminders[] = $percent;
            }
        }

        File::deleteDirectory($this->folder);

        $this->assertSame([50, 80, 90], $reminders);
    }

    public function test_an_agent_that_goes_on_without_its_terminal_reports_its_own_context(): void
    {
        $this->folder = sys_get_temp_dir().'/context-report-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);

        $inTerminal = $this->payloadOf(Claude\TerminalDriver::class, intdiv(self::SIZE * 37, 100));

        // What the terminal kept stays behind, as the session goes on without a window.
        File::put("{$this->folder}/headless", '');

        $withoutWindow = $this->payloadOf(Claude\RelayDriver::class, intdiv(self::SIZE * 94, 100));

        File::deleteDirectory($this->folder);

        $this->assertSame(37, $inTerminal['journal_context_percent']);
        $this->assertArrayNotHasKey('journal_context_percent', $withoutWindow);
        $this->assertSame(intdiv(self::SIZE * 94, 100), $withoutWindow['journal_context_tokens']);
        $this->assertSame(self::SIZE, $withoutWindow['journal_context_window']);
    }

    #[TestWith([Codex\TerminalDriver::class, 'gpt-6.2-sol'])]
    #[TestWith([Claude\TerminalDriver::class, 'claude-sonnet-5-6'])]
    public function test_the_hook_names_the_model_that_did_the_newest_work(string $driver, string $model): void
    {
        $this->folder = sys_get_temp_dir().'/context-report-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);

        $provider = new ($driver::provider())();
        $isClaude = $provider instanceof Claude\ClaudeAccountProvider;
        $record = $isClaude ? self::claudeModels('claude-opus-5-6', $model, '<synthetic>') : self::codexModels('gpt-6-luna', $model);

        File::put("{$this->folder}/transcript.jsonl", $record);

        $payload = $this->relayed("{$provider->files()->resourceFolder()}/context-usage.jq", $provider->key(), 0);

        File::deleteDirectory($this->folder);

        $this->assertSame($model, $payload['journal_answering_model']);
    }

    #[TestWith([Claude\TerminalDriver::class, true])]
    #[TestWith([Claude\TerminalDriver::class, false])]
    #[TestWith([Codex\TerminalDriver::class, true])]
    #[TestWith([Codex\TerminalDriver::class, false])]
    public function test_the_hook_says_whether_a_person_interrupted_the_last_turn(string $driver, bool $interrupted): void
    {
        $this->folder = sys_get_temp_dir().'/context-report-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);

        $provider = new ($driver::provider())();
        $isClaude = $provider instanceof Claude\ClaudeAccountProvider;
        $record = $isClaude ? self::claudeEnd($interrupted) : self::codexEnd($interrupted);

        File::put("{$this->folder}/transcript.jsonl", $record);

        $payload = $this->relayed("{$provider->files()->resourceFolder()}/context-usage.jq", $provider->key(), 0);

        File::deleteDirectory($this->folder);

        $this->assertSame($interrupted ? 'yes' : 'no', $payload['journal_interrupted']);
    }

    /**
     * Claude's transcript of a turn that a person interrupted and then left, or that was still at work.
     */
    private static function claudeEnd(bool $interrupted): string
    {
        $words = static fn (string $type, string $text): array => [
            'type' => $type,
            'message' => ['content' => [['type' => 'text', 'text' => $text]]],
        ];

        $lines = [$words('user', 'Build it.'), $words('assistant', 'Building.')];

        if ($interrupted) {
            $lines[] = $words('user', '[Request interrupted by user]');
            $lines[] = [
                'type' => 'user',
                'message' => ['content' => '<command-name>/exit</command-name>'],
            ];
        }

        $encoded = array_map(static fn (array $line): string => json_encode($line, JSON_THROW_ON_ERROR), $lines);

        return implode("\n", $encoded)."\n";
    }

    /**
     * Codex's rollout of a turn that a person interrupted, or that was still at work.
     */
    private static function codexEnd(bool $interrupted): string
    {
        $types = $interrupted ? ['task_started', 'turn_aborted'] : ['turn_aborted', 'task_started'];

        $lines = array_map(static fn (string $type): string => json_encode([
            'type' => 'event_msg',
            'payload' => ['type' => $type],
        ], JSON_THROW_ON_ERROR), $types);

        return implode("\n", $lines)."\n";
    }

    /**
     * Claude's transcript with one answer of each model, in order.
     */
    private static function claudeModels(string ...$models): string
    {
        $lines = array_map(static fn (string $model, int $number): string => json_encode([
            'type' => 'assistant',
            'uuid' => "line-{$number}",
            'message' => [
                'id' => "answer-{$number}",
                'model' => $model,
                'content' => [],
            ],
        ], JSON_THROW_ON_ERROR), $models, array_keys($models));

        return implode("\n", $lines)."\n";
    }

    /**
     * Codex's rollout with one turn of each model, in order.
     */
    private static function codexModels(string ...$models): string
    {
        $lines = array_map(static fn (string $model): string => json_encode([
            'type' => 'turn_context',
            'payload' => ['model' => $model],
        ], JSON_THROW_ON_ERROR), $models);

        return implode("\n", $lines)."\n";
    }

    /**
     * What the hook script of the driver sends the journal after a tool, while the context holds this many tokens.
     *
     * @param  class-string  $driver
     * @param  int  $tokens
     * @return array<string, mixed>
     */
    private function payloadOf(string $driver, int $tokens): array
    {
        $isClaude = $driver::provider() === Claude\ClaudeAccountProvider::class;
        $isSizedByUser = in_array($driver, self::SIZED_BY_THEIR_USER, true);
        $provider = new ($driver::provider())();

        File::put("{$this->folder}/transcript.jsonl", $isClaude ? self::claudeAnswer($tokens) : self::codexCount($tokens));

        if ($isSizedByUser) {
            $this->showStatusLine($tokens);
        }

        // The size an agent without a window is started with, which its hooks find in the environment of the driver.
        $started = $isSizedByUser ? 0 : $this->app->make(CompactionWindowReader::class)->windowFor(
            $provider,
            $provider->models()->needsCompactWindow() ? self::SIZE : 0,
        );

        return $this->relayed("{$provider->files()->resourceFolder()}/context-usage.jq", $provider->key(), $started);
    }

    /**
     * Claude's transcript with one answer, which used this many tokens.
     */
    private static function claudeAnswer(int $tokens): string
    {
        return json_encode([
            'type' => 'assistant',
            'uuid' => 'line-1',
            'message' => [
                'id' => 'answer-1',
                'content' => [],
                'usage' => ['cache_read_input_tokens' => $tokens],
            ],
        ], JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * Codex's rollout with one count of the tokens in use, and the window it works in.
     */
    private static function codexCount(int $tokens): string
    {
        return json_encode([
            'type' => 'event_msg',
            'payload' => [
                'type' => 'token_count',
                'info' => [
                    'last_token_usage' => ['total_tokens' => $tokens],
                    'model_context_window' => self::SIZE,
                ],
            ],
        ], JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * Has the status line of Claude keep what Claude tells it, in a chat whose user chose the size.
     */
    private function showStatusLine(int $tokens): void
    {
        File::put("{$this->folder}/settings.json", json_encode(['autoCompactWindow' => self::SIZE], JSON_THROW_ON_ERROR));

        $status = json_encode([
            'session_id' => 'session-1',
            'model' => ['id' => 'claude-opus-5-6'],
            'context_window' => [
                'used_percentage' => intdiv($tokens * 100, self::SIZE),
                'context_window_size' => 1_000_000,
            ],
        ], JSON_THROW_ON_ERROR);

        Process::env($this->environment())
            ->input($status)
            ->run(['sh', base_path('app/Drivers/Claude/resources/status-line.sh')])
            ->throw();
    }

    /**
     * The payload a journal gets from the hook script.
     *
     * @param  string  $reader  what reads the tokens from the driver's own file
     * @param  string  $provider
     * @param  int  $started  the size the driver was started with; 0 for one that chose its own
     * @return array<string, mixed>
     */
    private function relayed(string $reader, string $provider, int $started): array
    {
        $received = "{$this->folder}/received.json";

        $this->mockJournal ??= $this->startJournal($received);

        File::delete($received);
        File::put("{$this->folder}/origin", $this->mockJournal->address()."\n");

        $payload = json_encode([
            'hook_event_name' => 'PostToolUse',
            'session_id' => 'session-1',
            'transcript_path' => "{$this->folder}/transcript.jsonl",
        ], JSON_THROW_ON_ERROR);

        $environment = [
            ...$this->environment(),
            'JOURNAL_PROJECT_ROOT' => $this->folder,
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_CONTEXT_USAGE_READER' => $reader,
            ...($started === 0 ? [] : ['JOURNAL_CONTEXT_WINDOW' => (string) $started]),
        ];

        Process::env($environment)
            ->input($payload)
            ->run(['sh', base_path('app/Drivers/resources/journal-hook.sh'), $provider, 'PostToolUse'])
            ->throw();

        return File::json($received);
    }

    /**
     * A journal that keeps the payload it gets, and serves every hook of the test.
     */
    private function startJournal(string $received): MockServer
    {
        $router = "{$this->folder}/router.php";

        File::put($router, <<<'PHP'
            <?php
            file_put_contents(getenv('RECEIVED'), file_get_contents('php://input'));
            header('Content-Type: application/json');
            echo '{"exitCode": 0}';
            PHP);

        return MockServer::start($router, ['RECEIVED' => $received]);
    }

    /**
     * Where the scripts find the chat's settings and what the status line kept.
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        return [
            'CLAUDE_CONFIG_DIR' => $this->folder,
            'JOURNAL_CONTEXT_FOLDER' => "{$this->folder}/context",
            'JOURNAL_SESSION_FILE' => "{$this->folder}/session",
        ];
    }

    /**
     * What the journal tells the agent on this payload.
     *
     * @param  Actor  $agent
     * @param  array<string, mixed>  $payload
     * @return string
     */
    private function contextFor(Actor $agent, array $payload): string
    {
        $call = new HookCall('PostToolUse', $payload, ToolType::Other);

        return $this->app->make(CommandBus::class)
            ->dispatch(new ListenHookCommand($agent->actorId(), $call))
            ->context
            ->getOrElse('');
    }
}
