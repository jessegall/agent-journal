<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\EventRecorder;
use Tests\Drivers\SecondPromptSender;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(TerminalDriver::class)]
final class TerminalDriverTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SESSION = '00000000-0000-4000-8000-000000000001';

    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_the_first_prompt_is_the_last_argument_and_the_next_is_typed_while_idle(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-terminal.jsonl'));
        $events = new EventRecorder();
        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($this->newStart(), $events);

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());
        $run->send('Now reply with exactly the word: banana', PromptDelivery::unfollowed());

        $run->stop();
        $run->stop();

        $this->assertCount(1, $launcher->starts);
        $this->assertSame(['apple', 'apple', 'banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted, DriverOutputType::TurnCompleted], $events->turnEnds);
        $this->assertSame(self::SESSION, $run->sessionId());
    }

    public function test_a_waiting_message_reaches_claude_through_its_background_hook_by_default_and_typing_is_the_last_way(): void
    {
        $deliveryMethods = TerminalDriver::deliveryMethods();

        $this->assertSame(DeliveryMethod::BackgroundHook, $deliveryMethods[0]);
        $this->assertSame(DeliveryMethod::Typing, end($deliveryMethods));
    }

    public function test_a_stop_the_journal_refused_does_not_end_the_turn(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-terminal.jsonl'));

        $launcher->hookLog->refuseStop(1, 'Later.');

        $events = new EventRecorder();

        new TerminalDriver($launcher, $launcher->hookLog)
            ->start($this->newStart(), $events)
            ->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertSame(['banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted], $events->turnEnds);
    }

    public function test_a_prompt_sent_while_the_driver_is_busy_is_refused(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-terminal.jsonl'));
        $events = new SecondPromptSender();

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($this->newStart(), $events);

        $events->follow($run);

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertTrue($events->isRefused);
    }

    public function test_a_resumed_conversation_names_its_session_and_ends_its_turn_on_the_stop_hook(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-terminal-resumed.jsonl'));
        $events = new EventRecorder();

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            'unused',
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: new Some(self::SESSION),
        );

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($start, $events);

        $run->send('Reply with exactly the word: cherry', PromptDelivery::unfollowed());

        $this->assertSame(['cherry', 'cherry'], $events->texts);
        $this->assertSame(self::SESSION, $run->sessionId());
    }

    public function test_a_conversation_that_goes_on_as_a_copy_is_followed_to_its_new_session(): void
    {
        $recording = (string) file_get_contents(base_path('tests/Recordings/Drivers/claude-terminal-resumed.jsonl'));
        [$start, $rest] = explode("\n", $recording, 2);
        $copy = '00000000-0000-4000-8000-000000000002';
        $path = (string) tempnam(sys_get_temp_dir(), 'copy');

        file_put_contents($path, $start."\n".str_replace(self::SESSION, $copy, $rest));

        $launcher = RecordedDriver::fromFile($path);

        unlink($path);

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start(new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            'unused',
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: new Some(self::SESSION),
        ), new EventRecorder());

        $run->send('Reply with exactly the word: cherry', PromptDelivery::unfollowed());

        $this->assertSame($copy, $run->sessionId());
    }

    public function test_a_driver_that_exits_before_its_stop_hook_reports_no_end_of_the_turn(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-terminal-exited.jsonl'));
        $events = new EventRecorder();
        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($this->newStart(), $events);

        $run->send('/exit', PromptDelivery::unfollowed());

        $this->assertSame([], $events->turnEnds);
        $this->assertTrue($launcher->terminals[0]->isClosed);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  int|null  $size
     * @param  int  $chosen
     */
    #[TestWith([[], null, 0])]
    #[TestWith([['autoCompactWindow' => 600_000], 600_000, 600_000])]
    #[TestWith([['autoCompactWindow' => 2_000_000], 1_000_000, 2_000_000])]
    #[TestWith([
        [
            'autoCompactWindow' => 600_000,
            'modelSettings' => ['claude-opus-5-5' => ['autoCompactWindow' => 'auto']],
        ],
        null,
        0,
    ])]
    #[TestWith([
        [
            'autoCompactWindow' => 600_000,
            'modelSettings' => ['claude-opus-5-5' => ['autoCompactWindow' => 800_000]],
        ],
        800_000,
        800_000,
    ])]
    public function test_its_status_line_keeps_the_model_the_effort_and_the_size_the_user_chose_for_the_relay(
        array $settings,
        int|null $size,
        int $chosen,
    ): void {
        $folder = sys_get_temp_dir().'/context-'.Str::random(8);
        $limits = '"rate_limits":{"five_hour":{"used_percentage":12,"resets_at":1797700000}}';
        $context = '"context_window":{"used_percentage":42.5,"context_window_size":1000000}';
        $model = '"model":{"id":"claude-opus-5-5"},"effort":{"level":"high"}';
        $input = "{\"session_id\":\"session-1\",{$model},{$context},{$limits}}";
        $script = base_path('app/Drivers/Claude/resources/status-line.sh');

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/settings.json", json_encode((object) $settings, JSON_THROW_ON_ERROR));

        Process::env([
            'JOURNAL_CONTEXT_FOLDER' => $folder,
            'CLAUDE_CONFIG_DIR' => $folder,
        ])->input($input)->run(['sh', $script])->throw();

        $actual = File::json("{$folder}/session-1.json");

        $this->assertSame([
            'model' => 'claude-opus-5-5',
            'effort' => 'high',
            'percent' => 42.5,
            'window' => $size,
            'compact' => $chosen,
            'limits' => [[
                'window_minutes' => 300,
                'used_percent' => 12,
                'resets_at' => 1797700000,
            ]],
        ], $actual);
    }

    public function test_its_context_reader_reports_the_tokens_in_use_and_what_the_last_answer_says(): void
    {
        $answer = static fn (string $uuid, string $id, array $content): array => [
            'type' => 'assistant',
            'uuid' => $uuid,
            'timestamp' => now()->subSeconds(6)->utc()->format('Y-m-d\\TH:i:s.v\\Z'),
            'message' => [
                'id' => $id,
                'content' => [$content],
                'usage' => [
                    'input_tokens' => 10,
                    'cache_read_input_tokens' => 90,
                ],
            ],
        ];

        $text = static fn (string $words): array => [
            'type' => 'text',
            'text' => $words,
        ];

        $transcript = json_encode([
            $answer('u1', 'first', $text('Before.')),
            $answer('u2', 'last', $text('I look.')),
            $answer('u3', 'last', ['type' => 'tool_use']),
        ], JSON_THROW_ON_ERROR);

        $reader = base_path('app/Drivers/Claude/resources/context-usage.jq');

        $usage = Process::input($transcript)->run(['jq', '-c', '-f', $reader])->throw()->output();

        $usage = (string) preg_replace('/(?<="millisecondsAgo":)[67]\d{3}\b/', '__', trim($usage));
        $texts = '[{"id":"u2","text":"I look.","millisecondsAgo":__}]';

        $this->assertSame("{\"tokens\":100,\"texts\":{$texts},\"interrupted\":\"no\"}", $usage);
    }

    public function test_its_image_trusts_the_folder_the_driver_works_in(): void
    {
        $home = $this->emptyHome();

        $this->trustFolder($home, '/projects/a "quoted" folder');
        $this->trustFolder($home, '/projects/a "quoted" folder');

        $settings = File::json("{$home}/.claude.json");

        $trust = [
            'hasTrustDialogAccepted' => true,
            'hasCompletedProjectOnboarding' => true,
        ];

        $this->assertSame(['/projects/a "quoted" folder' => $trust], $settings['projects']);
    }

    /**
     * A start for a new conversation whose hook calls arrive under the test token.
     */
    private function newStart(): DriverStartOptions
    {
        return new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            self::SESSION,
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: None::create(),
        );
    }

    /**
     * A home folder of its own for the image's trust script, with the driver's settings folder in it.
     */
    private function emptyHome(): string
    {
        $home = sys_get_temp_dir().'/trust-'.Str::random(8);

        File::ensureDirectoryExists("{$home}/.claude");

        return $home;
    }

    /**
     * Runs the image's trust script on the folder, as the provider does before the driver starts.
     */
    private function trustFolder(string $home, string $folder): void
    {
        $script = base_path('app/Drivers/Claude/resources/trust-folder.sh');

        Process::env(['HOME' => $home])->run(['bash', $script, $folder])->throw();
    }

    public function test_an_effort_is_passed_to_claude(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-terminal-effort.jsonl'));

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            self::SESSION,
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: new Some(Effort::High),
            resumedSessionId: None::create(),
        );

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($start, new EventRecorder());

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertContains('--effort', $launcher->starts[0]->arguments);
    }

    public function test_the_driver_on_the_machine_signs_in_with_an_account_of_the_journal_too(): void
    {
        $this->assertTrue(TerminalDriver::signsInWithHeldAccounts());
    }

    public function test_its_agent_stays_in_a_terminal_on_an_account_that_signs_in_anywhere_and_on_no_other(): void
    {
        $this->actor();

        $machine = Account::query()->findOrFail($this->accountId());
        $held = Account::query()->findOrFail($this->codexAccount('Work'));
        $expected = $machine->provider->terminalDriver();
        $actual = TerminalDriver::driverOn($machine->asResource())->get();

        $this->assertSame(
            $expected,
            $actual,
        );

        $this->assertTrue(TerminalDriver::driverOn($held->asResource())->isEmpty());

        $claude = Account::query()->findOrFail($this->heldAccount(new ClaudeAccountProvider(), 'Work'));

        $this->assertSame(TerminalDriver::class, TerminalDriver::driverOn($claude->asResource())->get());
    }

    public function test_its_agent_on_the_users_machine_works_outside_any_container(): void
    {
        $this->assertFalse(TerminalDriver::worksInAgentContainer());
    }
}
