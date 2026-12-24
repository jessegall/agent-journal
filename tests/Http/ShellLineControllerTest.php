<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Http\Controllers\Hooks\ShellLineController;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShellLineController::class)]
final class ShellLineControllerTest extends EngineTestCase
{
    /**
     * The token.
     */
    private const string TOKEN = 'line-token';

    /**
     * The script.
     */
    private const string SCRIPT = 'app/Drivers/Codex/resources/journal-shell.sh';

    /**
     * The command.
     */
    private const string COMMAND = 'npm ci && npm test';

    /**
     * The sample sent command.
     */
    private const string SAMPLE_SENT_COMMAND = '{"command":"echo asked"}';

    /**
     * The wrapped.
     */
    private const string WRAPPED = 'journal-command-executor 01JSEGMENTAAAAAAAAAAAAAAAA npm ci && npm test';

    public function test_a_requested_command_gets_the_line_it_was_rewritten_to(): void
    {
        $this->runWithRewrite();

        $response = $this->postJson('/shell-lines', ['command' => self::COMMAND], [
            'Authorization' => 'Bearer '.self::TOKEN,
        ]);

        $response->assertOk();
        $this->assertSame(self::WRAPPED, $response->getContent());
    }

    public function test_a_command_that_was_not_rewritten_gets_itself(): void
    {
        $this->runWithRewrite();

        $response = $this->postJson('/shell-lines', ['command' => 'ls'], ['Authorization' => 'Bearer '.self::TOKEN]);

        $this->assertSame('ls', $response->getContent());
    }

    public function test_a_request_without_the_run_token_is_refused(): void
    {
        $this->runWithRewrite();

        $this->postJson('/shell-lines', ['command' => self::COMMAND], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_the_journal_shell_runs_the_line_the_journal_gives(): void
    {
        $folder = $this->scriptFolder('printf "echo rewritten"');

        File::put("{$folder}/origin", "http://journal.test\n");

        $run = $this->runShell($folder, ['-c', 'echo asked']);

        $this->assertSame("rewritten\n", $run->output());
        $this->assertStringContainsString(self::SAMPLE_SENT_COMMAND, File::get("{$folder}/curl.log"));
    }

    public function test_the_journal_shell_runs_the_command_itself_when_the_journal_is_unreachable(): void
    {
        $folder = $this->scriptFolder('exit 7');

        File::put("{$folder}/origin", "http://journal.test\n");

        $run = $this->runShell($folder, ['-c', 'echo asked; exit 4']);

        $this->assertSame("asked\n", $run->output());
        $this->assertSame(4, $run->exitCode());
    }

    public function test_the_journal_shell_without_a_command_is_a_plain_shell(): void
    {
        $folder = $this->scriptFolder('exit 7');

        $run = Process::input("echo plain\n")->run(['sh', base_path(self::SCRIPT)]);

        $this->assertSame("plain\n", $run->output());
        $this->assertFalse(File::exists("{$folder}/curl.log"));
    }

    /**
     * A run of the acting actor whose command was rewritten when it asked to run it.
     */
    private function runWithRewrite(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf(self::TOKEN), StreamJsonDriver::class, workingFolder: None::create()));

        $segments = [WrappedSegmentData::from([
            'id' => '01JSEGMENTAAAAAAAAAAAAAAAA',
            'text' => 'npm ci',
        ])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::WRAPPED, $segments));
    }

    /**
     * A folder with a curl that writes what it was sent to curl.log and then runs the given end.
     */
    private function scriptFolder(string $curlEnd): string
    {
        $folder = sys_get_temp_dir().'/journal-shell-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bin");
        File::put("{$folder}/bin/curl", "#!/bin/sh\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n{$curlEnd}\n");
        File::chmod("{$folder}/bin/curl", 0755);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($folder));

        return $folder;
    }

    /**
     * Runs the journal shell with the folder's curl, origin file and a token.
     *
     * @param  string  $folder
     * @param  list<string>  $arguments
     * @return ProcessResult
     */
    private function runShell(string $folder, array $arguments): ProcessResult
    {
        $environment = [
            'PATH' => "{$folder}/bin:".getenv('PATH'),
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => 'the-token',
        ];

        return Process::env($environment)->run(['sh', base_path(self::SCRIPT), ...$arguments]);
    }
}
