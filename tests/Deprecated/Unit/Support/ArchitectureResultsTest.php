<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Support;

use PHPUnit\Framework\AssertionFailedError;
use Tests\Architecture\TestCase as ArchitectureTestCase;
use Tests\Fixtures\Architecture\ResultsJudge;
use Tests\Deprecated\TestCase;

/**
 * The architecture tests' one assertion: every finding fails a whole run, and an affected run fails only on findings
 * that name a file it changed.
 */
final class ArchitectureResultsTest extends TestCase
{
    private string|false $changedFiles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->changedFiles = getenv(ArchitectureTestCase::CHANGED_FILES);
        putenv(ArchitectureTestCase::CHANGED_FILES);
    }

    protected function tearDown(): void
    {
        $name = ArchitectureTestCase::CHANGED_FILES;
        $setting = $this->changedFiles === false ? $name : "{$name}={$this->changedFiles}";
        putenv($setting);

        parent::tearDown();
    }

    public function test_a_whole_run_fails_on_any_result(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->judge()->validate(['app/Other.php:3 a finding']);
    }

    public function test_an_affected_run_fails_only_on_findings_in_the_changed_files(): void
    {
        putenv(ArchitectureTestCase::CHANGED_FILES."=app/Changed.php\ntests/ChangedTest.php");

        $this->judge()->validate(['app/Other.php:3 a finding', 'tests/Other.php:9 another']);
        $this->judge()->validate("app/Other.php:3 a finding\ntests/Other.php:9 another");
        $this->expectException(AssertionFailedError::class);

        $this->judge()->validate("app/Other.php:3 a finding\napp/Changed.php:12 its own finding");
    }

    private function judge(): ResultsJudge
    {
        return new ResultsJudge('judge');
    }
}
