<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PackageTestSuiteValidator;

/**
 * Every package's Unit, Machinery and entry tests (Commands, States, Routes, Mcp, Middleware, Reads) sit in a suite of
 * phpunit.xml, so the full run reaches a new package's tests without anyone editing the file.
 */
final class PackageTestSuitesTest extends TestCase
{
    public function test_every_package_test_folder_is_in_a_suite(): void
    {
        $this->assertSame([], ArchitectureTester::findingsOf(PackageTestSuiteValidator::class));
    }
}
