<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * Reads the processor times from a list of programs the test writes, in place of the one of the machine.
 */
#[ScriptTest('domain/Terminals/resources/terminal/lib/processor-times.sh')]
final class ProcessorTimesScriptTest extends EngineTestCase
{
    /**
     * The id of a segment of a shell line of the agent.
     */
    private const string SEGMENT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    /**
     * The id of a segment of a shell line of another agent.
     */
    private const string OUTSIDE_SEGMENT = '01JCCCCCCCCCCCCCCCCCCCCCCC';

    /**
     * The id of a process the journal started.
     */
    private const string PROCESS = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_a_process_and_a_running_segment_have_the_time_of_all_they_started(): void
    {
        $this->assertSame([self::SEGMENT => 3725.5, self::PROCESS => 86402.25], $this->timesIn([
            '1 0 99:00.00 init',
            '100 1 50:00.00 claude',
            '110 100 0:00.50 sh /home/me/bin/journal-command-executor '.self::SEGMENT.' npm test',
            '111 110 1:02:05.00 node npm test',
            '120 100 0:01.00 sh wait-for-work.sh',
            '130 120 0:00.25 sh -c make',
            '131 130 1-00:00:02 make',
            '200 1 0:09.00 claude',
            '210 200 0:09.00 sh /home/me/bin/journal-command-executor '.self::OUTSIDE_SEGMENT.' npm test',
            '300 100 0:07.00 tail -f journal-command-executor.log '.self::OUTSIDE_SEGMENT,
        ]));
    }

    public function test_nothing_is_read_where_nothing_runs(): void
    {
        $this->assertSame([], $this->timesIn(['100 1 0:01.00 claude']));
    }

    /**
     * The times the script reads for the driver with process 100, whose process of the journal runs as process 130.
     *
     * @param  list<string>  $programs  each with its id, its parent, its time and its command line
     * @return array<string, float>
     */
    private function timesIn(array $programs): array
    {
        $folder = sys_get_temp_dir().'/processor-times-'.Str::random(8);
        $script = base_path('domain/Terminals/resources/terminal/lib/processor-times.sh');

        File::ensureDirectoryExists("{$folder}/bin");
        File::ensureDirectoryExists("{$folder}/chat/processes");
        File::put("{$folder}/chat/processes/".self::PROCESS.'.log.pid', "130\n");
        File::put("{$folder}/programs", implode("\n", $programs)."\n");
        File::put("{$folder}/bin/ps", "#!/bin/sh\ncat '{$folder}/programs'\n");
        File::chmod("{$folder}/bin/ps", 0755);

        $result = Process::env(['PATH' => "{$folder}/bin:".getenv('PATH')])
            ->run(['sh', '-c', '. "$0"; processor_times "$1" 100', $script, "{$folder}/chat"]);

        File::deleteDirectory($folder);

        $this->assertSame('', $result->errorOutput());

        parse_str(str_replace(',', '&', $result->output()), $times);
        ksort($times);

        return array_map(floatval(...), $times);
    }
}
