<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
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
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-terminal.jsonl'));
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

    public function test_a_prompt_sent_while_the_driver_is_busy_is_refused(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-terminal.jsonl'));
        $events = new SecondPromptSender();

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($this->newStart(), $events);

        $events->follow($run);

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertTrue($events->isRefused);
    }

    public function test_a_resumed_conversation_names_its_session_and_ends_its_turn_on_the_stop_hook(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-terminal-resumed.jsonl'));
        $events = new EventRecorder();

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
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

    public function test_its_image_trusts_the_folder_the_driver_works_in(): void
    {
        $home = $this->emptyHome();

        File::put("{$home}/.codex/config.toml", "[features]\nhooks = true\n");

        $this->trustFolder($home, '/projects/a "quoted" folder');
        $this->trustFolder($home, '/projects/a "quoted" folder');

        $expected = "[features]\nhooks = true\n\n[projects.\"/projects/a \\\"quoted\\\" folder\"]\ntrust_level = \"trusted\"\n";

        $this->assertSame($expected, File::get("{$home}/.codex/config.toml"));
    }

    public function test_its_image_puts_the_settings_of_the_run_where_codex_reads_its_profile(): void
    {
        $home = $this->emptyHome();

        File::put("{$home}/run-settings", "web_search = \"disabled\"\n");

        $this->trustFolder($home, '/work', "{$home}/no-settings");
        $this->assertFileDoesNotExist("{$home}/.codex/journal.config.toml");

        $this->trustFolder($home, '/work', "{$home}/run-settings");
        $this->assertSame("web_search = \"disabled\"\n", File::get("{$home}/.codex/journal.config.toml"));
    }

    /**
     * A start for a new conversation whose hook calls arrive under the test token.
     */
    private function newStart(): DriverStartOptions
    {
        return new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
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

        File::ensureDirectoryExists("{$home}/.codex");

        return $home;
    }

    /**
     * Runs the image's trust script on the folder, as the provider does before the driver starts.
     */
    private function trustFolder(string $home, string $folder, string $settings = ''): void
    {
        $script = base_path('app/Drivers/Codex/resources/trust-folder.sh');

        Process::env(['HOME' => $home])->run(['bash', $script, $folder, $settings])->throw();
    }

    public function test_an_effort_is_passed_to_codex_as_its_reasoning_effort(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-terminal-effort.jsonl'));

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
            '/work',
            self::SESSION,
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: new Some(Effort::High),
            resumedSessionId: None::create(),
        );

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($start, new EventRecorder());

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertStringContainsString('model_reasoning_effort = "high"', $launcher->starts[0]->settings->get());
    }

    public function test_the_texts_of_its_rollout_come_with_how_long_ago_they_were_written(): void
    {
        $line = static fn (string $id, array $time): string => json_encode([
            ...$time,
            'type' => 'response_item',
            'payload' => [
                'type' => 'message',
                'role' => 'assistant',
                'id' => $id,
                'content' => [['text' => 'I look.']],
            ],
        ], JSON_THROW_ON_ERROR);

        $timed = $line('m1', ['timestamp' => now()->subSeconds(90)->utc()->format('Y-m-d\TH:i:s.v\Z')]);
        $reader = base_path('app/Drivers/Codex/resources/context-usage.jq');

        $usage = Process::input("{$timed}\n{$line('m2', [])}")
            ->run(['jq', '-s', '-c', '-f', $reader])
            ->throw()
            ->output();

        $texts = json_decode($usage, associative: true, flags: JSON_THROW_ON_ERROR)['texts'];

        $this->assertEqualsWithDelta(90_000, $texts[0]['millisecondsAgo'], 5_000);
        $this->assertSame(['id' => 'm2', 'text' => 'I look.'], $texts[1]);
    }

    public function test_a_message_of_the_journal_counts_as_shown_once_codex_wrote_it_down_for_the_agent(): void
    {
        $line = static fn (string $role, string $messageId): string => json_encode([
            'type' => 'response_item',
            'payload' => [
                'type' => 'message',
                'role' => $role,
                'content' => [['text' => 'New message: [inbox='.str_repeat('a', 26).", message={$messageId}, from=Ada]"]],
            ],
        ], JSON_THROW_ON_ERROR);

        $givenId = str_repeat('1', 26);
        $reader = base_path('app/Drivers/Codex/resources/context-usage.jq');

        $usage = Process::input("{$line('developer', $givenId)}\n{$line('assistant', str_repeat('2', 26))}")
            ->run(['jq', '-s', '-c', '-f', $reader])
            ->throw()
            ->output();

        $this->assertSame([$givenId], json_decode($usage, true)['shownMessages']);
    }

    public function test_the_driver_on_the_machine_signs_in_with_its_own_login_only(): void
    {
        $this->assertFalse(TerminalDriver::signsInWithHeldAccounts());
    }

    public function test_its_agent_stays_in_a_terminal_on_the_machines_login_and_never_moves_to_another(): void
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
    }

    public function test_its_agent_on_the_users_machine_works_outside_any_container(): void
    {
        $this->assertFalse(TerminalDriver::worksInAgentContainer());
    }
}
