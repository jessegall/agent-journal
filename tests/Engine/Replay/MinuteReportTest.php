<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use Tests\Hooks\Counting\DoneAgainCounter;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Hooks\Counting\WorkReadings;
use Tests\Hooks\MinuteReport;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MinuteReport::class)]
final class MinuteReportTest extends EngineTestCase
{
    public function test_the_biggest_change_stands_on_top_of_each_group(): void
    {
        $before = $this->play(['actors' => 900, 'messages' => 100, 'plans' => 5], queries: 1_005);
        $now = $this->play(['actors' => 890, 'messages' => 20, 'plans' => 5], queries: 915);

        $lines = $this->linesOf($now, $before);

        $this->assertLessThan($this->placeOf('  actors ', $lines), $this->placeOf('  messages ', $lines));
        $this->assertLessThan($this->placeOf('  plans ', $lines), $this->placeOf('  actors ', $lines));
        $this->assertMatchesRegularExpression('/100 \| +20 +-80%$/', $lines[$this->placeOf('  messages ', $lines)]);
    }

    public function test_it_says_what_one_of_each_kind_took(): void
    {
        $lines = $this->linesOf($this->play(['actors' => 40], queries: 40), $this->play(['actors' => 60], queries: 60));

        $this->assertMatchesRegularExpression('/ 4 \| 4 +15\.0 \| 10\.0 /', $lines[$this->placeOf('  tool tasks_index ', $lines)]);
    }

    public function test_an_answer_with_another_status_or_size_is_named(): void
    {
        $before = $this->play([], queries: 0, answers: [
            'agent 1, hook PreToolUse, 1' => [200, 10, 'a'],
            'agent 1, hook PreToolUse, 2' => [200, 10, 'a'],
            'agent 1, journal tools/call tasks_index, 1' => [200, 5_000, 'b'],
            'agent 1, journal tools/call tasks_index, 2' => [200, 5_000, 'b'],
        ]);

        $now = $this->play([], queries: 0, answers: [
            'agent 1, hook PreToolUse, 1' => [500, 10, 'a'],
            'agent 1, hook PreToolUse, 2' => [200, 10, 'a'],
            'agent 1, journal tools/call tasks_index, 1' => [200, 2_000, 'c'],
            'agent 1, journal tools/call tasks_index, 2' => [200, 5_010, 'c'],
        ]);

        $lines = $this->linesOf($now, $before);

        $this->assertStringEndsWith('200 |            500', $lines[$this->placeOf('  agent 1, hook PreToolUse, 1 ', $lines)]);
        $this->assertStringEndsWith('5000 |           2000', $lines[$this->placeOf('  agent 1, journal tools/call tasks_index, 1 ', $lines)]);
        $this->assertNotContains(true, array_map(static fn (string $line): bool => str_contains($line, 'PreToolUse, 2'), $lines));
        $this->assertNotContains(true, array_map(static fn (string $line): bool => str_contains($line, 'tasks_index, 2'), $lines));
    }

    public function test_a_first_play_and_one_beside_a_report_of_an_older_form_are_reported_too(): void
    {
        $now = $this->play(['actors' => 40], queries: 40);

        $alone = $this->linesOf($now, []);
        $older = $this->linesOf($now, ['work' => ['queries' => 7], 'waits' => ['hook Stop' => [5]]]);

        $this->assertMatchesRegularExpression('/^  actors +40$/', $alone[$this->placeOf('  actors ', $alone)]);
        $this->assertMatchesRegularExpression('/^  actors +40$/', $older[$this->placeOf('  actors ', $older)]);
    }

    public function test_every_command_done_again_stands_in_the_report_beside_the_number_of_the_version_before(): void
    {
        $commands = array_map(static fn (int $number): string => "Command{$number}", range(1, 20));
        $before = $this->play([], queries: 0);
        $now = $this->play([], queries: 0);

        $before['work'][DoneAgainCounter::COMMANDS] = ['LabelBoxCommand' => 7];
        $now['work'][DoneAgainCounter::COMMANDS] = [...array_fill_keys($commands, 90), 'LabelBoxCommand' => 7];

        $lines = $this->linesOf($now, $before);

        $this->assertMatchesRegularExpression('/ 7 \| +7 +same$/', $lines[$this->placeOf('  LabelBoxCommand ', $lines)]);
    }

    /**
     * What play-minute.php keeps of a play with these queries by table, and four calls of one tool that sent them.
     *
     * @param  array<string, int>  $tables
     * @param  int  $queries
     * @param  array<string, array{int, int, string}>  $answers  the status, size and words by the place of the request
     * @return array<string, mixed>
     */
    private function play(array $tables, int $queries, array $answers = []): array
    {
        return [
            'waits' => ['journal  tools/call tasks_index' => [3, 9, 4]],
            'refusals' => [],
            'took' => 16,
            'counts' => ['workers killed' => '0'],
            'answers' => array_map(static fn (array $answer): array => [
                'status' => $answer[0],
                'bytes' => $answer[1],
                'words' => $answer[2],
            ], $answers),
            'work' => [
                WorkCounts::TOTALS => ['queries' => $queries],
                'queries' => $tables,
                WorkReadings::RECORDS => ['notes' => 1],
                WorkCounts::COSTS => [
                    'tool tasks_index' => [
                        WorkCounts::TIMES => 4,
                        'queries' => $queries,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $now
     * @param  array<string, mixed>  $before
     * @return list<string>
     */
    private function linesOf(array $now, array $before): array
    {
        return explode("\n", new MinuteReport($now, $before)->text());
    }

    /**
     * The place of the line that starts so.
     *
     * @param  string  $start
     * @param  list<string>  $lines
     * @return int
     */
    private function placeOf(string $start, array $lines): int
    {
        $place = array_find_key($lines, static fn (string $line): bool => str_starts_with($line, $start));

        $this->assertNotNull($place, "No line starts with: {$start}");

        return $place;
    }
}
