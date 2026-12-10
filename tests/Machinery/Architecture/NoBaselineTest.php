<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BaselineScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No architecture test keeps a baseline: a list of known faults written down as allowed is wrong code kept, so every
 * test fails on every place it finds. It fails on any test code that names a baseline file.
 */
final class NoBaselineTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/Baselines';

    public function test_a_string_that_names_a_baseline_is_found_and_another_string_is_not(): void
    {
        $this->assertSame(
            ['tests/Fixtures/Baselines/BaselineReadingValidator.php:12'],
            self::baselinesIn([base_path(self::FIXTURES)]),
        );
    }

    #[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the architecture tests and the test support.')]
    public function test_no_architecture_test_keeps_a_baseline(): void
    {
        $this->assertNoResults(self::baselinesIn([base_path('tests/Architecture'), base_path('tests/Support')]));
    }

    /**
     * Where each string that names a baseline stands, as file and line from the project root.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function baselinesIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(BaselineScan::class, $folders) as $path => $findings) {
            foreach ($findings as $finding) {
                $found[] = str_replace(base_path().'/', '', $path).':'.$finding['line'];
            }
        }

        sort($found);

        return $found;
    }
}
