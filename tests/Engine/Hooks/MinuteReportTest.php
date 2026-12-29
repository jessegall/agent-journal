<?php

declare(strict_types=1);

namespace Tests\Engine\Hooks;

use Tests\Hooks\MinuteReport;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MinuteReport::class)]
final class MinuteReportTest extends EngineTestCase
{
    public function test_every_command_done_again_stands_in_the_report_once_beside_the_number_of_the_version_before(): void
    {
        $queries = array_map(static fn (int $table): string => "queries on table_{$table}", range(1, 80));

        $report = new MinuteReport(
            $this->played([...array_fill_keys($queries, 900), 'done again: LabelBoxCommand, at the commit' => 3]),
            $this->played(['done again: LabelBoxCommand, at the commit' => 7]),
        );

        preg_match_all('/^LabelBoxCommand, at the commit +(\d+) \| +(\d+)/m', $report->text(), $lines);

        $this->assertSame([['7'], ['3']], [$lines[1], $lines[2]]);
    }

    /**
     * A play in which only this was counted.
     *
     * @param  array<string, int>  $work
     * @return array{waits: array<string, list<int>>, refusals: array<string, int>, counts: array<string, string>, work: array<string, int>}
     */
    private function played(array $work): array
    {
        return ['waits' => ['hook' => [5]], 'refusals' => [], 'counts' => [], 'work' => $work];
    }
}
