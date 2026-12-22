<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\KeepsRecordedRequests;

#[ScriptTest('domain/Terminals/resources/terminal/run-process.sh')]
final class ProcessRunnerScriptTest extends EngineTestCase
{
    use KeepsRecordedRequests;

    private const string KEY = 'key-of-process-1';

    private const string AUTHORIZATION = 'Bearer '.self::KEY;

    public function test_the_process_runs_in_the_chat_folder_and_reports_its_start_output_and_end_with_its_key(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
        ]);

        $script = base_path('domain/Terminals/resources/terminal/run-process.sh');
        $command = 'pwd; echo printed; exit 3';

        $result = Process::input(self::KEY."\n")->run([
            'sh',
            $script,
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            $command,
        ]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $requests = $this->requestsIn($report);
        $signals = $this->requestsTo($report, '/shell-segments/process-1')->pluck('body');
        $output = $this->requestsTo($report, '/shell-segments/process-1/output')->last();
        $chat = realpath("{$folder}/chat");

        $this->assertSame('/shell-segments/process-1', $requests->first()['path'] ?? '');
        $this->assertSame('started', json_decode((string) $signals->first(), true)['signal']);
        $this->assertSame(3, json_decode((string) $signals->last(), true)['exitCode']);
        $this->assertStringContainsString("{$chat}\nprinted\n", $output['body'] ?? '');
        $this->assertSame([self::AUTHORIZATION], $requests->pluck('authorization')->unique()->values()->all());
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-1.log.pid");
    }

    public function test_an_end_the_journal_refuses_for_good_is_reported_once(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'SEGMENT_STATUS' => '401',
        ]);

        $result = Process::timeout(20)->input(self::KEY."\n")->run([
            'sh',
            base_path('domain/Terminals/resources/terminal/run-process.sh'),
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            'exit 0',
        ]);

        $journal->stop();

        $ends = $this->requestsTo($report, '/shell-segments/process-1')
            ->filter(static fn (array $request): bool => str_contains((string) $request['body'], '"stopped"'));

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertCount(1, $ends);
    }

    public function test_a_process_with_a_secret_gets_its_value_prints_its_token_and_reports_its_end_once(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";
        $token = '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]';

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/bundle/bin");
        File::copy(base_path('domain/Terminals/resources/terminal/run-process.sh'), "{$folder}/bundle/run-process.sh");
        File::copy(base_path('app/Drivers/resources/journal-command-executor.sh'), "{$folder}/bundle/bin/journal-command-executor");
        File::chmod("{$folder}/bundle/bin/journal-command-executor", 0755);

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
        ]);

        $result = Process::input(self::KEY."\n")->run([
            'sh',
            "{$folder}/bundle/run-process.sh",
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            "printf %s '{$token}' | wc -c; echo 'key {$token}'; echo \"run token \${JOURNAL_TOKEN:-none}\"; exit 4",
        ]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $signals = $this->requestsTo($report, '/shell-segments/process-1')->pluck('body');
        $output = $this->requestsTo($report, '/shell-segments/process-1/output')->last()['body'];

        $this->assertCount(2, $signals);
        $this->assertSame(4, json_decode((string) $signals->last(), true)['exitCode']);
        $this->assertStringContainsString("9\nkey {$token}\nrun token none\n", $output);
    }
}
