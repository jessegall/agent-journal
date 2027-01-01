<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Goals\Concerns\HasPriority;
use App\Engine\Goals\Contracts\Goal;
use App\Engine\Goals\Priority;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Priority::class)]
final class PriorityTest extends EngineTestCase
{
    #[TestWith([0, Priority::Low])]
    #[TestWith([15, Priority::Low])]
    #[TestWith([29, Priority::High])]
    #[TestWith([16, Priority::Normal])]
    #[TestWith([25, Priority::Normal])]
    #[TestWith([35, Priority::High])]
    #[TestWith([36, Priority::Critical])]
    #[TestWith([50, Priority::Critical])]
    public function test_a_number_between_two_priorities_reads_as_the_nearest(int $number, Priority $nearest): void
    {
        $this->assertSame($nearest, Priority::nearestTo($number));
    }

    public function test_a_record_that_keeps_its_priority_as_a_number_gives_that_number(): void
    {
        $goal = new class() implements Goal
        {
            use HasPriority;

            public int $priority = 27;
        };

        $this->assertSame(27, $goal->priority());
    }
}
