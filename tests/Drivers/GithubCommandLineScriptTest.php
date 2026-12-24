<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The script in the agent image that runs the GitHub command line with its requests going to the journal.
 */
#[ScriptTest('app/Drivers/resources/journal-gh.sh')]
final class GithubCommandLineScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'app/Drivers/resources/journal-gh.sh';

    /**
     * Stands in for socat: it opens the socket, keeps its arguments and its number, and stays until it is ended.
     */
    private const string RELAY = <<<'PHP'
        #!%s
        <?php
        $path = explode(',', substr($argv[1], strlen('UNIX-LISTEN:')))[0];
        $server = stream_socket_server("unix://{$path}");
        file_put_contents(getenv('TEST_FOLDER').'/relay', getmypid()."\n{$argv[2]}\n{$path}\n");
        sleep(60);
        PHP;

    /**
     * Stands in for the real command line: it prints what it was given.
     */
    private const string COMMAND_LINE = <<<'SH'
        #!/bin/sh
        echo "arguments: $*"
        echo "token: ${GH_TOKEN:-none}"
        echo "git: $(command -v git)"
        [ -z "${GH_CONFIG_DIR:-}" ] || cat "$GH_CONFIG_DIR/config.yml"
        exit "${TEST_STATUS:-0}"
        SH;

    private string $folder = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/gh-'.Str::lower(Str::random(8));

        File::ensureDirectoryExists("{$this->folder}/git");
        File::put("{$this->folder}/origin", "http://journal:54700\n");

        $programs = [
            'socat' => sprintf(self::RELAY, PHP_BINARY),
            'gh' => self::COMMAND_LINE,
            'git/git' => "#!/bin/sh\n",
        ];

        foreach ($programs as $name => $text) {
            File::put("{$this->folder}/{$name}", $text);
            File::chmod("{$this->folder}/{$name}", 0755);
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_it_signs_in_with_the_token_of_the_run_and_sends_its_requests_to_the_journal(): void
    {
        $output = $this->commandLine('a-run-token')->throw()->output();

        [$relayId, $address, $socket] = File::lines("{$this->folder}/relay")->all();

        $this->assertStringContainsString("arguments: issue list\n", $output);
        $this->assertStringContainsString("token: journal:a-run-token\n", $output);
        $this->assertStringContainsString("git: {$this->folder}/git/git\n", $output);
        $this->assertStringContainsString("http_unix_socket: {$socket}\n", $output);
        $this->assertSame('TCP:journal:54700', $address);
        $this->assertDirectoryDoesNotExist(dirname($socket));
        $this->assertFalse(posix_kill((int) $relayId, 0));
    }

    public function test_a_background_process_names_itself_and_a_failure_keeps_its_exit_code(): void
    {
        $result = $this->commandLine('a-run-token', [
            'JOURNAL_PROCESS' => 'process-7',
            'TEST_STATUS' => '4',
        ]);

        $this->assertSame(4, $result->exitCode());
        $this->assertStringContainsString("token: process-7:a-run-token\n", $result->output());
    }

    public function test_without_a_run_it_is_the_plain_command_line(): void
    {
        $this->assertStringContainsString("token: none\n", $this->commandLine('')->throw()->output());
        $this->assertFileDoesNotExist("{$this->folder}/relay");
    }

    /**
     * What the script gives for a list of issues.
     *
     * @param  string  $token
     * @param  array<string, string>  $environment
     * @return ProcessResult
     */
    private function commandLine(string $token, array $environment = []): ProcessResult
    {
        return Process::env([
            ...$environment,
            'JOURNAL_TOKEN' => $token,
            'JOURNAL_GH_PROGRAMS' => $this->folder,
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'TEST_FOLDER' => $this->folder,
            'PATH' => "{$this->folder}:".getenv('PATH'),
        ])->run(['sh', base_path(self::SCRIPT), 'issue', 'list']);
    }
}
