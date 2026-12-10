<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Parallel;

use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Parallel\CrashTolerantRunner;
use Tests\Deprecated\TestCase;

/**
 * A worker that dies on a fatal error fails its tests, and the run still runs and reports every other test.
 */
#[TestsMachinery(CrashTolerantRunner::class)]
final class CrashTolerantRunnerTest extends TestCase
{
    public function test_a_crashed_worker_fails_its_tests_and_the_run_reports_the_rest(): void
    {
        $run = new Process(
            [
                PHP_BINARY,
                'vendor/bin/paratest',
                '--runner='.CrashTolerantRunner::class,
                '--configuration=tests/Deprecated/Fixtures/Parallel/phpunit.xml',
                '--processes=2',
            ],
            base_path(),
        );

        $run->run();
        $output = $run->getOutput().$run->getErrorOutput();

        $this->assertSame(2, $run->getExitCode(), $output);
        $this->assertStringContainsString('CrashingProbe', $output);
        $this->assertMatchesRegularExpression('/Tests:\s+3,\s+Assertions:\s+3,\s+Failures:\s+1\b/', $output);
        $this->assertStringContainsString('FailingProbe::test_it_fails', $output);
    }
}
