<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\KeepsRecordedRequests;

/**
 * The script in the agent image that runs one command of a shell line, run for real beside mock programs.
 */
#[TestSubject('app/Drivers/resources/journal-command-executor.sh')]
final class CommandExecutorScriptTest extends EngineTestCase
{
    use KeepsRecordedRequests;
    use RunsAgentScripts;

    /**
     * The secret of the tests.
     */
    private const string SECRET_ID = '01jbbbbbbbbbbbbbbbbbbbbbbb';

    /**
     * Its value, with every character that means something to a shell or to sed.
     */
    private const string SECRET_VALUE = 'p[a]s\\s.*w/o"r$d&^~|';

    /**
     * What stands in a command in its place.
     */
    private const string TOKEN = '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]';

    public function test_a_command_keeps_its_input_its_output_and_its_exit_code(): void
    {
        $result = Process::env($this->environmentIn($this->scriptFolder()))->input('given')->run([
            'journal-command-executor',
            'segment-1',
            'sh',
            '-c',
            'cat; echo wrong >&2; exit 3',
        ]);

        $this->assertSame('given', $result->output());
        $this->assertSame("wrong\n", $result->errorOutput());
        $this->assertSame(3, $result->exitCode());
    }

    public function test_a_command_gets_the_id_of_its_newest_segment_as_its_mark(): void
    {
        $result = Process::env($this->environmentIn($this->scriptFolder()))->run([
            'journal-command-executor',
            'segment-1',
            'sh',
            '-c',
            'echo "$JOURNAL_SEGMENT"; journal-command-executor segment-2 sh -c \'echo "$JOURNAL_SEGMENT"\'',
        ]);

        $this->assertSame("segment-1\nsegment-2\n", $result->output());
    }

    public function test_a_command_runs_as_ever_when_it_may_not_write_its_file(): void
    {
        $folder = $this->scriptFolder();

        // Root may write everywhere, so a folder stands in the place of the file.
        File::ensureDirectoryExists("{$folder}/commands/segment-1");

        $result = Process::env([...$this->environmentIn($folder), 'JOURNAL_COMMANDS_FOLDER' => "{$folder}/commands"])
            ->run(['journal-command-executor', 'segment-1', 'echo', 'ran']);

        $this->assertSame("ran\n", $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    public function test_both_signals_go_to_the_signals_redis_on_one_connection(): void
    {
        $folder = $this->scriptFolder();

        $this->nameSignalsRedis($folder, "cat > \"{$folder}/sent\"");

        posix_mkfifo("{$folder}/sent", 0600);

        $result = $this->execute($folder, 'false');
        $sent = (string) file_get_contents("{$folder}/sent");
        $lines = explode("\r\n", $sent);

        $this->assertSame(1, $result->exitCode());

        $this->assertSame([
            'AUTH agent signals',
            'XADD signals MAXLEN ~ 10000 * token the-token segment segment-1 signal started exitCode 0',
            'XADD signals MAXLEN ~ 10000 * token the-token segment segment-1 signal stopped exitCode 1',
        ], array_slice($lines, 0, 3));
    }

    public function test_a_command_runs_as_ever_when_the_signals_redis_is_away(): void
    {
        $folder = $this->scriptFolder();

        $this->nameSignalsRedis($folder, 'exit 1');

        $this->assertSame(1, $this->execute($folder, 'false')->exitCode());
    }

    public function test_a_segment_runs_at_once_while_the_journal_is_slow_and_its_start_comes_before_its_end(): void
    {
        $folder = $this->scriptFolder();

        $this->holdCurl($folder);

        $started = hrtime(true);

        Process::env($this->environmentIn($folder))->run([
            'sh',
            "{$folder}/bin/journal-command-executor",
            'segment-1',
            'true',
        ])->throw();

        $seconds = (hrtime(true) - $started) / 1e9;
        $calls = $this->repliedCall($folder).$this->repliedCall($folder);

        $this->assertLessThan(1, $seconds);
        $this->assertStringContainsString('/shell-segments/segment-1', $calls);
        $this->assertLessThan(strpos($calls, 'signal=stopped'), strpos($calls, 'signal=started'));
    }

    public function test_a_start_a_busy_journal_did_not_take_is_sent_again_and_before_the_end(): void
    {
        $folder = $this->scriptFolder();
        $report = "{$folder}/report.jsonl";
        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'IS_BUSY' => 'yes',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");
        File::delete("{$folder}/bin/curl");

        Process::env($this->environmentIn($folder))->run(['journal-command-executor', 'segment-1', 'true'])->throw();

        while (! str_contains(File::exists($report) ? File::get($report) : '', 'signal=stopped')) {
            Sleep::for(20)->milliseconds();
        }

        $journal->stop();

        $signals = $this->requestsTo($report, '/shell-segments/segment-1')
            ->map(static fn (array $request): string => Str::before($request['body'], '&'));

        $this->assertSame(['signal=started', 'signal=started', 'signal=stopped'], $signals->all());
    }

    public function test_a_detached_segment_runs_in_a_session_of_its_own_and_still_reports_its_end(): void
    {
        $folder = $this->scriptFolder();

        $this->holdCurl($folder);

        File::put("{$folder}/bin/setsid", "#!/bin/sh\necho \"\$@\" >> \"{$folder}/setsid.log\"\nexec \"\$@\"\n");

        File::chmod("{$folder}/bin/setsid", 0755);

        $result = Process::env($this->environmentIn($folder))->run([
            'sh',
            "{$folder}/bin/journal-command-executor",
            '--detach',
            'segment-1',
            'sh',
            '-c',
            'exit 3',
        ]);

        $calls = $this->repliedCall($folder).$this->repliedCall($folder);

        $this->assertSame(3, $result->exitCode());
        $this->assertStringContainsString('segment-1 sh -c exit 3', File::get("{$folder}/setsid.log"));
        $this->assertStringContainsString('exitCode=3', $calls);
    }

    /**
     * Names a signals Redis in the folder and puts a socat on its path that does the line given.
     */
    private function nameSignalsRedis(string $folder, string $line): void
    {
        File::put("{$folder}/signals", "journal.test:6379\n");
        File::put("{$folder}/bin/socat", "#!/bin/sh\n{$line}\n");

        File::chmod("{$folder}/bin/socat", 0755);
    }

    /**
     * Runs a command through the script and waits for all its output.
     */
    private function execute(string $folder, string ...$command): ProcessResult
    {
        return Process::env($this->environmentIn($folder))->run(['journal-command-executor', 'segment-1', ...$command]);
    }

    /**
     * Makes the mock curl wait until the test lets it go, as a journal that answers late.
     */
    private function holdCurl(string $folder): void
    {
        File::put("{$folder}/bin/curl", "#!/bin/sh\ncat \"{$folder}/gate\" > /dev/null\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n");

        $this->pipeCalls($folder);

        posix_mkfifo("{$folder}/gate", 0600);
    }

    /**
     * Lets the held mock curl send its next call, as a journal that answers late, and gives back that call.
     */
    private function repliedCall(string $folder): string
    {
        file_put_contents("{$folder}/gate", '');

        return (string) file_get_contents("{$folder}/curl.log");
    }

    public function test_a_token_reaches_the_command_as_its_value_and_everything_printed_shows_the_token(): void
    {
        $folder = $this->folderWithSecret(self::SECRET_VALUE);

        $result = Process::env($this->environmentIn($folder))->input('given')->run([
            'journal-command-executor',
            'segment-1',
            'sh',
            '-c',
            'cat; printf "%s" "$1" | wc -c | tr -d " "; echo "key=$1"; echo "wrong $1" >&2; exit 3',
            'sh',
            self::TOKEN,
        ]);

        $this->assertSame('given'.strlen(self::SECRET_VALUE)."\nkey=".self::TOKEN."\n", $result->output());
        $this->assertSame('wrong '.self::TOKEN."\n", $result->errorOutput());
        $this->assertSame(3, $result->exitCode());
    }

    public function test_a_mark_the_journal_has_no_value_for_stays_as_it_is(): void
    {
        $folder = $this->folderWithSecret(self::SECRET_VALUE);
        $mark = '[[task:'.self::SECRET_ID.']]';

        $result = Process::env($this->environmentIn($folder))
            ->run(['journal-command-executor', 'segment-1', 'echo', $mark, self::TOKEN]);

        $this->assertSame("{$mark} ".self::TOKEN."\n", $result->output());

        $alone = Process::env($this->environmentIn($folder))->run(['journal-command-executor', 'segment-1', 'echo', $mark]);

        $this->assertSame(["{$mark}\n", ''], [$alone->output(), $alone->errorOutput()]);
    }

    public function test_a_segment_that_pipes_on_hands_over_the_value_and_the_next_masks_it(): void
    {
        $folder = $this->folderWithSecret('the-value');
        $id = self::SECRET_ID;
        $token = self::TOKEN;

        $result = Process::env($this->environmentIn($folder))->run([
            'sh',
            '-c',
            "JOURNAL_LINE_SECRETS=secret:{$id} JOURNAL_LINE_PIPED=yes journal-command-executor segment-1 printf '%s' '{$token}'"
                ." | JOURNAL_LINE_SECRETS=secret:{$id} journal-command-executor segment-2 sed 's/^/got /; s/value/value!/'",
        ]);

        $this->assertSame("got {$token}!", trim($result->output()));

        $plain = Process::env($this->environmentIn($folder))->run([
            'sh',
            '-c',
            "JOURNAL_LINE_SECRETS=secret:{$id} JOURNAL_LINE_PIPED=yes journal-command-executor segment-1 printf '%s' '{$token}'"
                ." | JOURNAL_LINE_SECRETS=secret:{$id} journal-command-executor segment-2 cat",
        ]);

        $this->assertSame($token, trim($plain->output()));
    }

    public function test_a_literal_segment_keeps_the_token_and_never_requests_its_value(): void
    {
        $folder = $this->folderWithSecret('the-value');

        File::append("{$folder}/bin/curl", "echo \"\$*\" >> \"{$folder}/requests\"\n");
        File::put("{$folder}/requests", '');

        $environment = [...$this->environmentIn($folder), 'JOURNAL_LINE_LITERAL' => 'yes'];

        $result = Process::env($environment)->run([
            'journal-command-executor',
            'segment-1',
            'sh',
            '-c',
            'printf "%s %s" "$1" "${JOURNAL_LINE_LITERAL:-unset}"',
            'sh',
            self::TOKEN,
        ]);

        $this->assertSame(self::TOKEN.' unset', $result->output());
        $this->assertStringNotContainsString('line-tokens', File::get("{$folder}/requests"));
    }

    public function test_a_command_with_a_secret_the_agent_may_not_use_does_not_run(): void
    {
        $folder = $this->scriptFolder();

        File::put("{$folder}/bin/curl", implode("\n", [
            '#!/bin/sh',
            'cat > /dev/null',
            'while [ $# -gt 1 ]; do [ "$1" != --output ] || file=$2; shift; done',
            'case "$1" in */line-tokens/*) printf "Ask its owner." > "$file"; printf 403 ;; esac',
        ])."\n");
        $this->nameSignalsRedis($folder, "cat > \"{$folder}/sent\"");

        posix_mkfifo("{$folder}/sent", 0600);

        $result = $this->execute($folder, 'touch', "{$folder}/ran", self::TOKEN);

        $this->assertSame(1, $result->exitCode());
        $this->assertSame("Ask its owner.\n", $result->errorOutput());
        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertStringContainsString('signal stopped exitCode 1', (string) file_get_contents("{$folder}/sent"));
    }

    #[TestWith(['ps'])]
    #[TestWith(['printenv'])]
    #[TestWith(['env'])]
    public function test_what_can_print_an_environment_never_shows_the_key_of_a_run(string $program): void
    {
        $folder = $this->scriptFolder();
        $printed = 'JOURNAL_TOKEN=madeUpKeyOfAnother other madeUpKeyOfMine';

        File::put("{$folder}/bin/{$program}", "#!/bin/sh\nprintf '%s\\n' '{$printed}'\n");
        File::chmod("{$folder}/bin/{$program}", 0755);

        $environment = [...$this->environmentIn($folder), 'JOURNAL_TOKEN' => 'madeUpKeyOfMine'];
        $result = Process::env($environment)->run([
            'sh',
            '-c',
            "JOURNAL_LINE_PIPED=yes journal-command-executor segment-1 {$program} | cat",
        ]);

        $this->assertSame("JOURNAL_TOKEN=[[run key]] other [[run key]]\n", $result->output());
    }

    /**
     * A folder whose journal gives the value of the secret and knows no other.
     */
    private function folderWithSecret(string $value): string
    {
        $folder = $this->scriptFolder();

        File::put("{$folder}/value", $value);

        File::put("{$folder}/bin/curl", implode("\n", [
            '#!/bin/sh',
            'cat > /dev/null',
            'while [ $# -gt 1 ]; do [ "$1" != --output ] || file=$2; shift; done',
            'case "$1" in',
            '    *"/line-tokens/secret/'.self::SECRET_ID.'") cat "'.$folder.'/value" > "$file"; printf 200 ;;',
            '    */line-tokens/*) printf 404 ;;',
            'esac',
        ])."\n");

        return $folder;
    }
}
