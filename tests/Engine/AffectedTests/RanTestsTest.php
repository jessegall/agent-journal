<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Override;
use Tests\Support\AffectedTests\RanTests;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The report of a run counts its tests, and a run that ended early has none.
 */
#[TestSubject(RanTests::class)]
final class RanTestsTest extends EngineTestCase
{
    private string $report;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->report = (string) tempnam(sys_get_temp_dir(), 'ran-tests-');
    }

    #[Override]
    protected function tearDown(): void
    {
        @unlink($this->report);

        parent::tearDown();
    }

    public function test_a_whole_report_counts_every_test_once(): void
    {
        file_put_contents($this->report, <<<'XML'
            <testsuites>
              <testsuite name="all" tests="50"><testsuite name="one" tests="20"/><testsuite name="two" tests="30"/></testsuite>
            </testsuites>
            XML);

        $this->assertSame(50, RanTests::countIn($this->report));
        $this->assertSame(1, RanTests::countFilesIn($this->report));
    }

    public function test_a_run_that_ended_early_has_none(): void
    {
        $this->assertSame(0, RanTests::countIn($this->report));

        file_put_contents($this->report, '<testsuites><testsuite name="all" tests="50">');

        $this->assertSame(0, RanTests::countIn($this->report));
        $this->assertSame(0, RanTests::countIn($this->report.'-gone'));
        $this->assertSame(0, RanTests::countFilesIn($this->report));
    }
}
