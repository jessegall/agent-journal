<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use PHPUnit\Framework\AssertionFailedError;
use Tests\Architecture\TestCase as ArchitectureTestCase;
use Tests\Fixtures\Architecture\FindingsJudge;
use Tests\TestCase;

/**
 * The architecture tests' one assertion: every finding fails a whole run, and an affected run fails only on findings
 * that name a file it changed.
 */
final class ArchitectureFindingsTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv(ArchitectureTestCase::CHANGED_FILES);
        parent::tearDown();
    }

    public function test_a_whole_run_fails_on_any_finding(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->judge()->check(['app/Other.php:3 a finding']);
    }

    public function test_an_affected_run_fails_only_on_findings_in_the_changed_files(): void
    {
        putenv(ArchitectureTestCase::CHANGED_FILES."=app/Changed.php\ntests/ChangedTest.php");

        $this->judge()->check(['app/Other.php:3 a finding', 'tests/Other.php:9 another']);
        $this->judge()->check("app/Other.php:3 a finding\ntests/Other.php:9 another");
        $this->expectException(AssertionFailedError::class);

        $this->judge()->check("app/Other.php:3 a finding\napp/Changed.php:12 its own finding");
    }

    private function judge(): FindingsJudge
    {
        return new FindingsJudge('judge');
    }
}
