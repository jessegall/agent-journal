<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\AffectedTests\CheckWork;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A check that does too much work fails with its numbers, and one that starts cold does not.
 */
#[TestSubject(CheckWork::class)]
final class CheckWorkTest extends EngineTestCase
{
    #[TestWith([0, 0, CheckWork::MOST_REQUESTS, CheckWork::MOST_PROGRAMS, '', 0], 'an unchanged tree')]
    #[TestWith([3, 0, CheckWork::MOST_REQUESTS + 12, 4, '', 0], 'three changed files')]
    #[TestWith([1, 1, 20, 4, '', 1], 'a file parsed a second time')]
    #[TestWith([501, 0, 40, 4, '', 1], 'most files parsed beside a full store')]
    #[TestWith([1000, 1000, 40, 4, 'the store was empty', 0], 'a cold start')]
    #[TestWith([0, 0, CheckWork::MOST_REQUESTS + 1, 4, '', 1], 'one request too many')]
    #[TestWith([0, 0, 20, CheckWork::MOST_PROGRAMS + 1, '', 1], 'one program too many')]
    #[TestWith([1000, 0, 16_000, 4, 'the store was empty', 1], 'too many requests, also when cold')]
    public function test_too_much_work_is_a_fault(
        int $parsed,
        int $again,
        int $requests,
        int $programs,
        string $coldReason,
        int $faults,
    ): void {
        $work = new CheckWork(1000, $parsed, $again, 1000, $requests, $programs, $coldReason);

        $this->assertCount($faults, $work->faults());
    }

    public function test_the_line_names_the_reason_of_a_cold_start(): void
    {
        $line = new CheckWork(10, 10, 0, 0, 20, 4, 'the store was empty')->line();

        $this->assertStringContainsString('the store was empty', $line);
    }
}
