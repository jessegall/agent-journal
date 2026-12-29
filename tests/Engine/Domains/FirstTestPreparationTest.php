<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\QueryPlans\GrowingTables;

#[RunTestsInSeparateProcesses]
#[TestSubject(GrowingTables::class)]
final class FirstTestPreparationTest extends EngineTestCase
{
    public function test_the_growing_tables_are_read_before_the_first_test_of_a_run_starts(): void
    {
        $this->assertTrue(GrowingTables::isRead());
    }
}
