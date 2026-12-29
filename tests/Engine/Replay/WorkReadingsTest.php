<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use Illuminate\Support\Facades\File;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Hooks\Counting\WorkReadings;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkReadings::class)]
final class WorkReadingsTest extends EngineTestCase
{
    public function test_a_play_did_what_was_counted_after_it_and_not_before(): void
    {
        $folder = storage_path('framework/testing/'.uniqid('readings-', true));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        $this->writeReading("{$folder}/before", rowsFound: 10, records: 7, calls: 2, gets: 5, processor: 4_000, written: 100);
        $this->writeReading("{$folder}/after", rowsFound: 25, records: 4, calls: 9, gets: 5, processor: 9_000, written: 4_196);

        $counted = [
            implode(WorkCounts::SEPARATOR, [WorkCounts::TOTALS, 'queries']) => 6,
            implode(WorkCounts::SEPARATOR, ['queries', 'actors']) => 6,
            implode(WorkCounts::SEPARATOR, [WorkCounts::COSTS, 'tool tasks_index', 'queries']) => 6,
        ];

        $work = new WorkReadings("{$folder}/before", "{$folder}/after")->workWith($counted);

        $this->assertSame(6, $work[WorkCounts::TOTALS]['queries']);
        $this->assertSame(15, $work[WorkCounts::TOTALS]['rows found by an index']);
        $this->assertSame(['queries' => 6], $work[WorkCounts::COSTS]['tool tasks_index']);
        $this->assertSame(['actors' => -3], $work[WorkReadings::RECORDS]);
        $this->assertSame(['select * from "actors" where "id" in ($…)' => 7], $work['queries sent most']);

        // Of the cache nothing was asked meanwhile, and what the counting itself sends is left out.
        $this->assertArrayNotHasKey('commands of Redis, by name', $work);

        // Two containers of one service count as one.
        $this->assertSame(['copies' => 10], $work['milliseconds of processor']);
        $this->assertSame(['copies' => 8_192], $work['bytes written to disk']);
        $this->assertSame(['copies' => 1_400], $work['bytes sent over the network']);
        $this->assertSame(['copies' => 14], $work['reads of programs']);
        $this->assertSame(['copies' => 2_000], $work['bytes of memory at most']);
        $this->assertSame(7, $work[WorkCounts::TOTALS]['programs started on the machine']);
    }

    /**
     * Writes a reading as read-work.sh does, of a journal with two containers of one service.
     */
    private function writeReading(
        string $folder,
        int $rowsFound,
        int $records,
        int $calls,
        int $gets,
        int $processor,
        int $written,
    ): void {
        File::ensureDirectoryExists($folder);

        File::put("{$folder}/database.json", json_encode([
            'totals' => ['rows found by an index' => $rowsFound],
            'tables' => ['actors' => ['rows added' => 1]],
            'records' => ['actors' => $records],
            'queries' => [
                [
                    'text' => "select * from \"actors\"\n where \"id\" in (\$1, \$2)",
                    'times' => $calls - 1,
                    'rows' => 3,
                    'pages' => 0,
                ],
                [
                    'text' => 'select * from "actors" where "id" in ($1, $2, $3)',
                    'times' => 1,
                    'rows' => 3,
                    'pages' => 0,
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        File::put("{$folder}/cache.txt", implode("\r\n", [
            '# Commandstats',
            "cmdstat_get:calls={$gets},usec=3,usec_per_call=3.00",
            "cmdstat_hincrby:calls={$calls},usec=3,usec_per_call=3.00",
        ]));

        $sent = $calls * 100;
        $started = 1_000 + $calls;

        $container = <<<TEXT
            == copies
            memory.peak 1000
            pids.peak 4
            usage_usec {$processor}
            user_usec 1
            254:0 rbytes=0 wbytes={$written} rios=0 wios=1 dbytes=0 dios=0
                lo: 9 9 0 0 0 0 0 0 9 9 0 0 0 0 0 0
              eth0: 5 1 0 0 0 0 0 0 {$sent} 1 0 0 0 0 0 0
            cpu  1 2 3
            processes {$started}
            rchar: 5
            syscr: {$calls}
            TEXT;

        File::put("{$folder}/containers.txt", "{$container}\n{$container}\n== hooks\n");
    }
}
