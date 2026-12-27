<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests;

use Domain\Tasks\Enums\TaskPriority;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskPriority::class)]
final class TaskPriorityTest extends EngineTestCase
{
    #[TestWith([0, TaskPriority::Low])]
    #[TestWith([15, TaskPriority::Low])]
    #[TestWith([29, TaskPriority::High])]
    #[TestWith([16, TaskPriority::Normal])]
    #[TestWith([25, TaskPriority::Normal])]
    #[TestWith([36, TaskPriority::Critical])]
    #[TestWith([50, TaskPriority::Critical])]
    public function test_a_number_between_two_priorities_reads_as_the_nearest(int $number, TaskPriority $nearest): void
    {
        $this->assertSame($nearest, TaskPriority::nearestTo($number));
    }
}
