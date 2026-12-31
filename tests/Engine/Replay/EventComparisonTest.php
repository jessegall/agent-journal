<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use Tests\Hooks\Counting\WorkCounts;
use Tests\Hooks\EventComparison;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EventComparison::class)]
final class EventComparisonTest extends EngineTestCase
{
    public function test_what_one_of_a_class_takes_more_than_before_is_named(): void
    {
        $before = $this->report([
            'command SendMessageCommand' => [WorkCounts::TIMES => 2, 'queries' => 10, 'cache hits' => 2],
            'listener PinMessageLinks' => [WorkCounts::TIMES => 4, 'queries' => 8],
        ]);
        $now = $this->report([
            'command SendMessageCommand' => [WorkCounts::TIMES => 1, 'queries' => 7, 'cache hits' => 1],
            'listener PinMessageLinks' => [WorkCounts::TIMES => 8, 'queries' => 16],
        ]);

        $lines = new EventComparison($before, $now)->costlier();

        $this->assertCount(1, $lines);
        $this->assertStringContainsString('command SendMessageCommand', $lines[0]);
        $this->assertStringContainsString('queries', $lines[0]);
        $this->assertStringContainsString('5.00 |       7.00', $lines[0]);
    }

    public function test_a_class_that_is_new_is_named_apart(): void
    {
        $now = $this->report(['job CompareAgentPublication' => [WorkCounts::TIMES => 1, 'queries' => 3]]);

        $text = new EventComparison($this->report([]), $now)->text();

        $this->assertStringContainsString('Nothing costs more than before.', $text);
        $this->assertStringContainsString('job CompareAgentPublication', $text);
    }

    /**
     * @param  array<string, array<string, int>>  $costs
     * @return array<string, mixed>
     */
    private function report(array $costs): array
    {
        return ['work' => [WorkCounts::COSTS => $costs]];
    }
}
