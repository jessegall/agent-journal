<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Illuminate\Support\Facades\File;
use Tests\Support\AffectedTests\CheckOutcome;
use Tests\Support\AffectedTests\TestFaults;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\Exceptions\TestTimedOut;

/**
 * A test that ran out of time is told apart from one that failed, with the part it was in.
 */
#[TestSubject(TestFaults::class)]
final class TestFaultsTest extends EngineTestCase
{
    public function test_each_part_that_runs_out_of_time_is_named(): void
    {
        $faults = $this->faultsOf([
            'test_setup' => TestTimedOut::preparing('Acme\ShelfTest::test_setup', 60),
            'test_body' => TestTimedOut::after('Acme\ShelfTest::test_body', 2),
            'test_checks' => TestTimedOut::checking('Acme\ShelfTest::test_checks with data set "two shelves"', 60),
        ]);

        $this->assertSame([
            'Ran out of time · Acme\ShelfTest::test_setup · in setup',
            'Ran out of time · Acme\ShelfTest::test_body · in the test',
            'Ran out of time · Acme\ShelfTest::test_checks · in the checks after it',
        ], $faults->ranOutLines());
        $this->assertSame(CheckOutcome::RanOutOfTime, $faults->outcomeOfFailedRun());
    }

    public function test_one_failure_beside_a_test_out_of_time_makes_the_run_fail(): void
    {
        $faults = $this->faultsOf([
            'test_setup' => TestTimedOut::preparing('Acme\ShelfTest::test_setup', 60),
            'test_count' => 'Failed asserting that 2 is identical to 1.',
        ]);

        $this->assertCount(1, $faults->ranOutLines());
        $this->assertSame(CheckOutcome::Failed, $faults->outcomeOfFailedRun());
    }

    public function test_a_run_without_a_report_failed(): void
    {
        $this->assertSame(CheckOutcome::Failed, TestFaults::in(storage_path('framework/testing/no-report.xml'))->outcomeOfFailedRun());
    }

    /**
     * The faults of a report with an error for each method, from a timeout or a message.
     *
     * @param  array<string, TestTimedOut|string>  $errors
     * @return TestFaults
     */
    private function faultsOf(array $errors): TestFaults
    {
        $log = storage_path('framework/testing/faults-'.bin2hex(random_bytes(8)).'.xml');
        $cases = '';

        foreach ($errors as $method => $error) {
            $report = $error instanceof TestTimedOut ? $error::class.': '.$error->getMessage() : $error;
            $cases .= "<testcase name=\"{$method}\" class=\"Acme\\ShelfTest\"><error>".htmlspecialchars($report).'</error></testcase>';
        }

        $this->beforeApplicationDestroyed(static fn () => File::delete($log));
        File::ensureDirectoryExists(dirname($log));
        File::put($log, "<testsuites><testsuite>{$cases}</testsuite></testsuites>");

        return TestFaults::in($log);
    }
}
