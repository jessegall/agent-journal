<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\CountsPrograms;
use Tests\Support\Terminal\KeepsRecordedRequests;
use Tests\Support\Terminal\RunsContainerCommands;

#[TestSubject('domain/Terminals/resources/terminal/run-process.sh')]
final class ProcessRunnerScriptTest extends EngineTestCase
{
    use BundlesWaiter;
    use CountsPrograms;
    use KeepsRecordedRequests;
    use RunsContainerCommands;

    private const string KEY = 'key-of-process-1';

    private const string OUTPUT = '/shell-segments/process-1/output';

    private const string AUTHORIZATION = 'Bearer '.self::KEY;

    public function test_the_process_runs_in_the_project_folder_and_reports_its_start_output_and_end_with_its_key(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
        ]);

        $script = $this->runnerIn($folder);
        $project = realpath("{$folder}/my project");
        $command = 'pwd -P; pwd -P > ran-here; echo printed; sleep 0.5; exit 3';

        $result = Process::input(self::KEY."\n")->run([
            'sh',
            $script,
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            $command,
            $project,
        ]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $requests = $this->requestsIn($report);
        $signals = $this->requestsTo($report, '/shell-segments/process-1')->pluck('body');
        $output = $this->requestsTo($report, '/shell-segments/process-1/output')->last();

        $this->assertSame('/shell-segments/process-1', $requests->first()['path'] ?? '');
        $this->assertSame('started', json_decode((string) $signals->first(), true)['signal']);
        $this->assertSame(3, json_decode((string) $signals->last(), true)['exitCode']);
        $this->assertSame("{$project}\nprinted\n", $output['body'] ?? '');
        $this->assertSame("{$project}\n", File::get("{$project}/ran-here"));
        $this->assertCount(1, File::allFiles($project));
        $this->assertSame("{$project}\nprinted\n", File::get("{$folder}/chat/processes/process-1.log"));
        $this->assertSame([self::AUTHORIZATION], $requests->pluck('authorization')->unique()->values()->all());
        $this->assertMatchesRegularExpression('/^[1-9]\d* no$/', $output['memory'] ?? '');
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-1.log.pid");
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-1.log.memory");
    }

    public function test_what_a_command_prints_goes_once_and_after_that_only_what_is_new(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $runner = $this->runnerIn($folder);

        File::put("{$folder}/functions.sh", Str::beforeLast(File::get($runner), 'main "$@"'));

        // The functions of the runner, with a journal that notes each part and answers as it is told.
        $script = 'cd "$(dirname "$1")"; . "$1"; '
            .'post_status() { printf "%s from %s to %s\n" "$(cat "${3#@}")" "${6:-start}" "${7:-end}" >> sent; echo "$answer"; }; '
            .'go() { post_added_output a p k log "$1" "$2" || post_output a p k log "$2"; }; '
            .'answer=204; printf one > log; go 0 3; printf " two" >> log; go 3 7; '
            .'answer=409; printf " six" >> log; go 7 11; cat sent';

        $result = Process::run(['sh', '-c', $script, $runner, "{$folder}/functions.sh"]);

        $this->assertSame([
            'one from start to 3',
            ' two from 3 to end',
            ' six from 7 to end',
            'one two six from start to 11',
        ], explode("\n", rtrim($result->output())), $result->errorOutput());
    }

    public function test_an_end_is_reported_once_nothing_the_command_left_runs_here_or_in_a_container(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $processId = (string) Str::ulid();
        $commandLine = 'sleep '.random_int(100_000, 999_999);

        File::ensureDirectoryExists("{$folder}/my project");

        $environment = $this->containerEnvironmentIn($folder, "{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        $this->limitOrphansTo("{$folder}/bundle", $commandLine);

        // The container goes on with two programs after its command ended, one of them with an empty environment, and
        // this machine with two.
        $inContainer = "trap \"\" TERM; {$commandLine} & (env -i {$commandLine} &)";
        $command = "{$commandLine} & setsid {$commandLine} & docker exec app sh -c '{$inContainer}'; exit 4";

        $result = Process::env($environment)->timeout(30)->input(self::KEY."\n")->run([
            'sh',
            $this->runnerIn($folder),
            $journal->address(),
            "{$folder}/chat",
            $processId,
            $command,
            realpath("{$folder}/my project"),
        ]);

        $journal->stop();

        $end = $this->requestsTo("{$folder}/report.jsonl", "/shell-segments/{$processId}")->pluck('body')->last();
        $left = $this->runningCommands($commandLine);

        $this->killCommands($commandLine);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame([], $left);
        $this->assertSame(4, json_decode((string) $end, true)['exitCode']);
        $this->assertSame([], File::files("{$folder}/chat/commands"));
    }

    public function test_a_terminal_that_ends_every_program_at_once_leaves_the_runner_to_report_the_end(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        // A terminal that closes ends all programs below it: the runner first, then what it runs.
        $command = "kill -TERM \"\$(cat '{$folder}/chat/processes/process-1.log.runner')\"; kill -TERM \$\$";

        $result = Process::input(self::KEY."\n")->run([
            'sh',
            $this->runnerIn($folder),
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            $command,
            realpath("{$folder}/my project"),
        ]);

        $journal->stop();

        $end = $this->requestsTo("{$folder}/report.jsonl", '/shell-segments/process-1')->pluck('body')->last();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame(143, json_decode((string) $end, true)['exitCode']);
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-1.log.runner");
    }

    public function test_a_start_that_comes_twice_at_once_runs_once(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        $twice = 'for i in 1 2; do printf "key\n" | sh "$@" & done; wait';
        $project = realpath("{$folder}/my project");
        $command = 'echo ran >> ran-here';

        Process::timeout(20)
            ->run([
                'sh',
                '-c',
                $twice,
                'sh',
                $this->runnerIn($folder),
                $journal->address(),
                "{$folder}/chat",
                'process-1',
                $command,
                $project,
            ])
            ->throw();

        $journal->stop();

        $this->assertSame("ran\n", File::get("{$project}/ran-here"));
    }

    #[TestWith(['false', true])]
    #[TestWith(['true', false])]
    public function test_a_process_gives_way_and_one_that_starts_agents_keeps_the_ordinary_place(
        string $keepsPlace,
        bool $givesWay,
    ): void {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        $project = realpath("{$folder}/my project");
        $runner = $this->runnerIn($folder);
        $chat = "{$folder}/chat";
        $command = 'nice > place';

        Process::timeout(20)
            ->input("key\n")
            ->run(['sh', $runner, $journal->address(), $chat, 'process-1', $command, $project, 'false', $keepsPlace])
            ->throw();

        $journal->stop();

        $ordinary = (int) Process::run(['nice'])->output();
        $place = (int) File::get("{$project}/place");

        $this->assertSame($givesWay, $place > $ordinary);
    }

    public function test_an_end_the_journal_refuses_for_good_is_reported_once(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'SEGMENT_STATUS' => '401',
        ]);

        $result = Process::timeout(20)->input(self::KEY."\n")->run([
            'sh',
            $this->runnerIn($folder),
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            'exit 0',
            realpath("{$folder}/my project"),
        ]);

        $journal->stop();

        $ends = $this->requestsTo($report, '/shell-segments/process-1')
            ->filter(static fn (array $request): bool => str_contains((string) $request['body'], '"stopped"'));

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertCount(1, $ends);
    }

    public function test_a_start_and_the_last_output_the_journal_did_not_take_go_again_before_the_end(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'IS_BUSY' => '1',
        ]);

        $result = Process::timeout(20)->input(self::KEY."\n")->run([
            'sh',
            $this->runnerIn($folder),
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            'echo printed',
            realpath("{$folder}/my project"),
        ]);

        $journal->stop();

        $signals = $this->requestsTo($report, '/shell-segments/process-1')
            ->map(static fn (array $request): string => json_decode((string) $request['body'], true)['signal']);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame(['started', 'started', 'stopped'], $signals->values()->all());
        $this->assertSame("printed\n", $this->requestsTo($report, '/shell-segments/process-1/output')->last()['body']);
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-1.log.exit");
    }

    public function test_a_process_with_a_secret_gets_its_value_prints_its_token_and_reports_its_end_once(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";
        $token = '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]';

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/my project");
        File::ensureDirectoryExists("{$folder}/bundle/bin");

        File::copy(
            base_path('app/Drivers/resources/journal-command-executor.sh'),
            "{$folder}/bundle/bin/journal-command-executor",
        );

        File::chmod("{$folder}/bundle/bin/journal-command-executor", 0755);

        $project = realpath("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
        ]);

        $result = Process::input(self::KEY."\n")->run([
            'sh',
            $this->runnerIn($folder),
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            "printf %s '{$token}' | wc -c; echo 'key {$token}'; echo \"run token \${JOURNAL_TOKEN:-none}\"; pwd -P; exit 4",
            $project,
        ]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $signals = $this->requestsTo($report, '/shell-segments/process-1')->pluck('body');
        $output = $this->requestsTo($report, '/shell-segments/process-1/output')->last()['body'];

        $this->assertCount(2, $signals);
        $this->assertSame(4, json_decode((string) $signals->last(), true)['exitCode']);
        $this->assertStringContainsString("9\nkey {$token}\nrun token none\n{$project}\n", $output);
    }

    #[TestWith([''])]
    #[TestWith(['/gone'])]
    #[TestWith(['/link'])]
    public function test_a_process_whose_project_folder_is_gone_or_moved_never_runs_and_fails(string $root): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/elsewhere");

        File::link("{$folder}/elsewhere", "{$folder}/link");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
        ]);

        $project = $root === '' ? '' : realpath($folder).$root;

        $result = Process::input(self::KEY."\n")->run([
            'sh',
            $this->runnerIn($folder),
            $journal->address(),
            "{$folder}/chat",
            'process-1',
            "touch {$folder}/ran",
            $project,
        ]);

        $journal->stop();

        $signals = $this->requestsTo($report, '/shell-segments/process-1')->pluck('body');
        $output = $this->requestsTo($report, '/shell-segments/process-1/output')->last();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertCount(2, $signals);
        $this->assertSame(126, json_decode((string) $signals->last(), true)['exitCode']);
        $this->assertNotSame('', trim((string) ($output['body'] ?? '')));
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-1.log.runner");
    }

    public function test_a_quiet_command_starts_ten_programs_a_minute_and_is_looked_at_again_soon_once_it_prints(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);

        $command = 'until [ -f ../speak ]; do /bin/sleep 0.05; done; echo spoke; '
            .'until [ -f ../stop ]; do /bin/sleep 0.05; done';

        $started = $this->countedRunIn($folder, $command, [
            'speak' => 190,
            'stop' => 240,
        ]);

        // The looks at the memory slow down to one a minute first, and how soon depends on the speed of the machine.
        $steady = $started->filter(static fn (array $start): bool => $start['second'] >= 120 && $start['second'] < 180);
        $sleeps = $started->where('name', 'sleep')->where('second', '<', 240);

        $this->assertLessThanOrEqual(10, $steady->count(), $steady->map(static fn (array $start): string => "{$start['name']}@{$start['second']}")->implode(' '));
        $this->assertSame('10', $sleeps->where('second', '>=', 100)->first()['word']);
        $this->assertContains('2', $sleeps->where('second', '>=', 190)->pluck('word'));
        $this->assertSame("spoke\n", $this->requestsTo("{$folder}/report.jsonl", self::OUTPUT)->last()['body']);
    }

    public function test_the_output_of_a_command_that_prints_goes_every_two_seconds(): void
    {
        $folder = sys_get_temp_dir().'/process-'.Str::random(8);
        $command = 'until [ -f ../stop ]; do echo line; /bin/sleep 0.05; done';

        $started = $this->countedRunIn($folder, $command, ['stop' => 20]);

        $sleeps = $started->where('name', 'sleep')->where('second', '<', 20)->pluck('word')->unique()->values();

        $this->assertSame(['2'], $sleeps->all());
        $this->assertGreaterThan(5, $this->requestsTo("{$folder}/report.jsonl", self::OUTPUT)->count());
    }

    /**
     * Runs the command in the folder of its project while every program the runner starts is counted.
     *
     * @param  string  $folder
     * @param  string  $command
     * @param  array<string, int>  $moments
     * @return Collection<int, array{name: string, second: int, word: string}>
     */
    private function countedRunIn(string $folder, string $command, array $moments): Collection
    {
        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        $runner = $this->runnerIn($folder);
        $project = realpath("{$folder}/my project");

        $result = Process::env(['PATH' => $this->countingPathIn($folder, $moments)])
            ->timeout(50)
            ->input(self::KEY."\n")
            ->run(['sh', $runner, $journal->address(), "{$folder}/chat", 'process-1', $command, $project]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        return $this->startedIn($folder);
    }

    /**
     * The process runner in a bundle folder inside the folder, as the journal command holds it.
     */
    private function runnerIn(string $folder): string
    {
        return dirname($this->waiterIn($folder, 'codex')).'/run-process.sh';
    }
}
