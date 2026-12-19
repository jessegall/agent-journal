<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\MockServer;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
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

        $result = Process::run([
            'sh',
            $script,
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            self::KEY,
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
}
