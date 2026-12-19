<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\MockServer;
use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Terminal\KeepsRecordedRequests;

#[ScriptTest('domain/Terminals/resources/terminal/wait-for-work.sh')]
final class TerminalWaiterScriptTest extends EngineTestCase
{
    use BundlesWaiter;
    use KeepsRecordedRequests;

    /**
     * The run token.
     */
    private const string RUN_TOKEN = 'token-of-the-terminal-run';

    /**
     * How long the mock program lives, in seconds, before its waiter stops.
     */
    private const int PROGRAM_SECONDS = 5;

    public function test_a_process_the_journal_started_runs_beside_the_chat_and_reports_with_its_own_key(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'PROCESS_COMMAND' => 'echo from-the-process',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');
        $program = 'sh "$0" codex "$1" & sleep '.self::PROGRAM_SECONDS;

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])
            ->timeout(30)
            ->run(['sh', '-c', $program, $waiter, "{$folder}/chat"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $requests = $this->requestsTo($report, '/hooks/journal/terminal-processes');
        $signals = $this->requestsTo($report, '/shell-segments/process-1');
        $output = $this->requestsTo($report, '/shell-segments/process-1/output')->last();

        $this->assertSame(['Bearer '.self::RUN_TOKEN], $requests->pluck('authorization')->unique()->values()->all());
        $this->assertSame(['Bearer key-of-process-1'], $signals->pluck('authorization')->unique()->values()->all());
        $this->assertSame("from-the-process\n", $output['body'] ?? '');
        $this->assertSame(0, json_decode((string) $signals->pluck('body')->last(), true)['exitCode']);
    }

    public function test_a_chat_the_journal_ended_is_marked_disconnected_for_the_command_and_the_display(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/display");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
            'WAKE_STATUS' => '401',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');
        $program = 'sh "$0" codex "$1" & sleep '.self::PROGRAM_SECONDS;

        $environment = [
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
        ];

        $result = Process::env($environment)->timeout(30)->run(['sh', '-c', $program, $waiter, "{$folder}/chat"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileExists("{$folder}/chat/disconnected");
        $this->assertFileExists("{$folder}/display/disconnected");
    }

    public function test_it_ends_when_the_folder_of_its_chat_is_gone_while_the_program_runs(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");

        File::put("{$folder}/origin", "http://127.0.0.1:9\n");

        $waiter = $this->waiterIn($folder, 'codex');
        $program = 'sh "$0" codex "$1" & while [ ! -d "$1/wake.lock" ]; do sleep 0.1; done; rm -rf "$1"; wait';

        $result = Process::env(['JOURNAL_ORIGIN_FILE' => "{$folder}/origin"])
            ->timeout(10)
            ->run(['sh', '-c', $program, $waiter, "{$folder}/chat"]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertDirectoryDoesNotExist("{$folder}/chat");
    }
}
