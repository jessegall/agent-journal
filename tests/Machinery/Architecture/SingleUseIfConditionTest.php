<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\SingleUseIfConditionScan;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\InlineIfConditions;
use Tests\Architecture\TestCase;

/**
 * An if holds its one condition itself: a variable that holds a single condition, with at most one call and no
 * closure, and is read only by the if below it is folded into that if. Joined conditions, chains and closures keep
 * their name, and so does a variable read again.
 */
final class SingleUseIfConditionTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/SingleUseIfCondition/Cleanup.php';

    private const string FOLDED_FIXTURE = 'tests/Fixtures/SingleUseIfCondition/cleanup-folded.txt';

    public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new InlineIfConditions(), SingleUseIfConditionScan::class, [self::FIXTURE]);

        $this->assertSame([], $found);
    }

    public function test_the_fixer_folds_each_single_condition_into_its_if(): void
    {
        $tree = new CodebaseTree([base_path(self::FIXTURE)]);

        new InlineIfConditions()->run($tree, new Committer(false), $this->app);

        $this->assertStringEqualsFile(base_path(self::FOLDED_FIXTURE), $tree->touchedFiles()[0]->committedCode());
    }
}
