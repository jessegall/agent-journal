<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\AfterCommitByHandScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A fact defers itself with ->afterCommit(): no code builds an AfterCommit by hand, but the DefersUntilCommit trait
 * that gives every fact that method.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app, the domains and the tests.')]
final class AfterCommitByHandTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/AfterCommitByHand/AfterCommitByHand.php';

    private const string TRAIT = 'app/Bus/Results/DefersUntilCommit.php';

    public function test_the_fixture_is_found_where_it_builds_one_by_hand_and_the_trait_passes(): void
    {
        $found = ScanCache::findingsByFile(
            new AfterCommitByHandScan(),
            [base_path(self::FIXTURE), base_path(self::TRAIT)],
        );

        $this->assertSame([base_path(self::FIXTURE) => [23], base_path(self::TRAIT) => []], $found);
    }

    public function test_no_code_builds_an_after_commit_by_hand(): void
    {
        $folders = [app_path(), base_path('domain'), base_path('tests')];
        $built = [];

        foreach (ScanCache::findingsInFolders(new AfterCommitByHandScan(), $folders) as $path => $lines) {
            $relative = substr($path, strlen(base_path()) + 1);

            if ($relative === self::FIXTURE) {
                continue;
            }

            foreach ($lines as $line) {
                $built[] = "{$relative}:{$line}";
            }
        }

        $this->assertNoResults($built, "Defer a fact with ->afterCommit(), never new AfterCommit(...):\n".implode("\n", $built));
    }
}
