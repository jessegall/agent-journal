<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\AfterCommitByHandScan;
use Tests\Architecture\TestCase;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\InteractsWithBus;

/**
 * A handler, listener or state defers work with $this->afterCommit(...) of InteractsWithBus: no code of the app or the
 * domains builds an AfterCommit by hand or asks a fact to defer itself; the bus's own tests may.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app, the domains and the tests.')]
final class AfterCommitByHandTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/AfterCommitByHand/AfterCommitByHand.php';

    private const string TRAIT = 'app/Bus/Concerns/InteractsWithBus.php';

    public function test_the_fixture_is_found_where_it_builds_one_by_hand_and_the_trait_passes(): void
    {
        $found = ArchitectureTester::findingsByFile(AfterCommitByHandScan::class,
            [base_path(self::FIXTURE), base_path(self::TRAIT)],
        );

        $this->assertSame([base_path(self::FIXTURE) => [21, 23], base_path(self::TRAIT) => []], $found);
    }

    public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new InteractsWithBus(), AfterCommitByHandScan::class, [self::FIXTURE]);

        $this->assertSame([], $found);
    }

    public function test_no_code_builds_an_after_commit_by_hand(): void
    {
        $folders = [app_path(), base_path('domain')];
        $built = [];

        foreach (ArchitectureTester::findingsInFolders(AfterCommitByHandScan::class, $folders) as $path => $lines) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($lines as $line) {
                $built[] = "{$relative}:{$line}";
            }
        }

        $this->assertNoResults($built, 'Use $this->afterCommit(...); php tools/refactor interacts-with-bus --apply rewrites these.');
    }
}
