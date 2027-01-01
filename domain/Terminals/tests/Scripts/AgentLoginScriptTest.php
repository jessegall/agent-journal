<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Triggers\ReadingJournalTools;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\TerminalSession;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * How a child agent on the user's machine signs in, run for real with a mock Claude and a mock journal.
 */
#[TestSubject('resources/terminal-drivers/claude/lib/drivers/claude.sh')]
final class AgentLoginScriptTest extends EngineTestCase
{
    /**
     * A setup token in the shape of a real one.
     */
    private const string TOKEN = 'sk-ant-oat01-FAKEFAKEFAKEFAKE_fake-0001';

    private string $folder;

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_claude_gets_the_token_of_the_account_and_no_way_to_the_users_own_login(): void
    {
        $seen = $this->turnWith($this->login());

        $this->assertSame([
            'prompt=the work',
            'token='.self::TOKEN,
            'login folder=of the chat',
            'own key=',
            'named account=',
            'instructions=Count twice.',
            'full at=800000, hooks say 800000',
            'failure=',
        ], $seen);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_the_token_and_the_key_stand_in_no_process_and_no_file(): void
    {
        $this->turnWith($this->login());

        $processes = File::get("{$this->folder}/seen.processes");

        $this->assertTrue(str_contains($processes, 'token-of-the-run'));
        $this->assertFalse(str_contains($processes, self::TOKEN));
        $this->assertFalse(str_contains($processes, 'key-of-the-launcher'));

        // What the mocks themselves wrote down.
        File::delete(["{$this->folder}/seen", "{$this->folder}/response"]);

        $kept = Process::run(['grep', '-rlE', self::TOKEN.'|key-of-the-launcher', $this->folder]);

        $this->assertSame('', $kept->output());
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_without_an_account_claude_uses_the_login_of_the_user_as_before(): void
    {
        $seen = $this->turnWith('', status: '204');

        $this->assertSame([
            'prompt=the work',
            'token=',
            'login folder=',
            'own key=key-of-the-user',
            'named account=ada@example.com',
            'instructions=Count twice.',
            'full at=800000, hooks say 800000',
            'failure=',
        ], $seen);
    }

    #[TimeLimit(30, 'it starts a terminal and the display around the driver, as it does for real')]
    public function test_claude_in_a_terminal_gets_the_token_and_nothing_else_shows_it(): void
    {
        $server = $this->journalWith($this->login());
        $script = base_path('tests/Fixtures/Terminals/terminal-login.sh');
        $command = "sh '{$script}' '{$this->folder}' '".base_path()."' '{$server->address()}'";
        $terminal = new TerminalSession($command, ['PATH' => (string) getenv('PATH')]);

        $terminal->waitFor('finished');
        $terminal->waitForExit();
        $server->stop();

        $this->assertSame([
            'terminal=yes',
            'token='.self::TOKEN,
            'login folder=of the chat',
            'own key=',
            'named account=',
            'login file=',
            'status=7',
            'own key after=key-of-the-user',
        ], explode("\n", trim(File::get("{$this->folder}/seen"))));

        $this->assertStringNotContainsString(self::TOKEN, File::get("{$this->folder}/seen.processes"));

        // What the mocks themselves wrote down.
        File::delete(["{$this->folder}/seen", "{$this->folder}/response"]);

        $kept = Process::run(['grep', '-rlE', self::TOKEN.'|key-of-the-launcher', $this->folder]);

        $this->assertSame('', $kept->output());
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_token_claude_refuses_ends_the_child_with_the_words_of_the_journal(): void
    {
        $seen = $this->turnWith($this->login(), isRefused: true);

        $this->assertSame(['refused account=01JACCOUNT', 'failure=Work is signed out.'], array_slice($seen, -2));
        $this->assertSame(['/terminal/sessions/context-window', '/terminal/sessions/login'], $this->requests());
    }

    #[TestWith(['workspace routing discovery unauthorized (401)', 'refused'])]
    #[TestWith(['unexpected status 401 Unauthorized', 'refused'])]
    #[TestWith(['Your refresh token was already used.', 'refused'])]
    #[TestWith(['You have hit your usage limit.', 'other'])]
    public function test_codex_reads_a_refused_login_from_the_end_of_its_turn(string $answer, string $expected): void
    {
        $folder = sys_get_temp_dir().'/codex-refused-'.Str::random(8);
        $script = 'JOURNAL_BUNDLE=$2; mkdir -p "$2/lib/sign-ins"; for name in project-tools-commands project-skills '
            .'session-folder newest-script sign-ins/codex; do : > "$2/lib/$name.sh"; done; '
            .'. "$1/resources/terminal-drivers/codex/lib/drivers/codex.sh"; '
            .'is_login_refused "$2" && echo refused || echo other';

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/turn.jsonl", json_encode(['type' => 'turn.failed', 'error' => ['message' => $answer]])."\n");

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), $folder]);

        $this->assertSame($expected, trim($result->output()), $result->errorOutput());

        File::deleteDirectory($folder);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_an_account_without_a_token_never_starts_claude(): void
    {
        $seen = $this->turnWith($this->login(''));

        $this->assertSame(['failure=Work is signed out.'], $seen);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_journal_that_refuses_the_login_never_starts_claude(): void
    {
        $seen = $this->turnWith('', status: '403');

        $this->assertSame(['failure=launcher.login_unsent'], $seen);
    }

    #[TestWith(['', 'knows', '--allowedTools JOURNAL_TOOLS'])]
    #[TestWith(['session-1', 'is older', '--resume session-1 --allowedTools JOURNAL_TOOLS'])]
    #[TestWith(['session-1', 'knows', '--allow-account-switch --resume session-1 --allowedTools JOURNAL_TOOLS'])]
    public function test_a_turn_that_goes_on_a_session_allows_another_account_where_claude_can(
        string $session,
        string $claude,
        string $expected,
    ): void {
        // A mock Claude that names the flag in its help, or not, and writes down what a turn starts it with.
        $script = <<<'SH'
            print_text() { :; }
            has_project_instructions() { :; }
            run_in_new_group() { "$@"; }
            claude() { case $1 in --help) [ "$CLAUDE" = knows ] && echo --allow-account-switch ;; *) echo "$*" ;; esac; }
            env() { shift 3; "$@"; }
            JOURNAL_SERVER_FOLDER=/server
            mkdir -p "$3/lib"
            for name in claude-login project-tools-commands project-instructions session-folder project-skills \
                claude-settings; do : > "$3/lib/$name.sh"; done
            JOURNAL_BUNDLE=$3
            . "$1/resources/terminal-drivers/claude/lib/drivers/claude.sh"
            run_turn /chat haiku low "$2"
            SH;

        $result = Process::env(['CLAUDE' => $claude])->run([
            'sh',
            '-c',
            $script,
            'sh',
            base_path(),
            $session,
            sys_get_temp_dir().'/bundle-'.Str::random(8),
        ]);

        $this->assertStringContainsString('--print', $result->output(), $result->errorOutput());

        $this->assertSame(
            str_replace('JOURNAL_TOOLS', $this->unattendedTools(), $expected),
            trim(Str::after($result->output(), '--append-system-prompt  ')),
        );
    }

    /**
     * The journal's tools a turn that may not skip its questions runs: those that only read, search or answer.
     */
    private function unattendedTools(): string
    {
        $reading = array_diff(ReadingJournalTools::NAMES, ['folder_read']);
        $names = [...$reading, 'search', 'messages_create', 'message_reactions_add', 'processes_await'];

        sort($names);

        return implode(' ', array_map(static fn (string $name): string => "mcp__journal__{$name}", $names));
    }

    /**
     * What the mock Claude saw in its turn, a line each, and why the child agent ended.
     *
     * @param  string  $response  what the journal gives back
     * @param  bool  $isRefused  whether Claude refuses the token; said in a word, as every process is read
     * @param  string  $status  the status of the response
     * @return list<string>
     */
    private function turnWith(string $response, bool $isRefused = false, string $status = '200'): array
    {
        $server = $this->journalWith($response, $status);

        $script = base_path('tests/Fixtures/Terminals/subagent-login.sh');

        $arguments = [
            'sh',
            $script,
            $this->folder,
            base_path(),
            $server->address(),
            $isRefused ? 'refuses' : 'accepts',
        ];

        $result = Process::timeout(25)->run($arguments);

        $server->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertStringNotContainsString(self::TOKEN, $result->errorOutput());

        return explode("\n", trim($result->output()));
    }

    /**
     * A mock journal that gives back the response, with a new folder for all the test writes.
     */
    private function journalWith(string $response, string $status = '200'): MockServer
    {
        $this->folder = sys_get_temp_dir().'/agent-login-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);

        File::put("{$this->folder}/response", $response);

        return MockServer::start(base_path('tests/Fixtures/Terminals/login-journal.php'), [
            'REPORT_FILE' => "{$this->folder}/requests",
            'RESPONSE_FILE' => "{$this->folder}/response",
            'STATUS' => $status,
            'CONTEXT_WINDOW' => '800000',
        ]);
    }

    /**
     * The response of a journal whose account Work has the token.
     */
    private function login(string $token = self::TOKEN): string
    {
        return json_encode([
            'token' => $token,
            'refusal' => 'Work is signed out.',
            'account' => '01JACCOUNT',
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * The addresses the script asked the journal for.
     *
     * @return list<string>
     */
    private function requests(): array
    {
        return explode("\n", trim(File::get("{$this->folder}/requests")));
    }
}
