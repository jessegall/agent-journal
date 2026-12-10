<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\SingleUseIfConditionScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\InlineIfConditions;

/**
 * An if holds its one condition itself: a variable that holds a single condition, with at most one call and no
 * closure, and is read only by the if below it is folded into that if. Joined conditions, chains and closures keep
 * their name, and so does a variable read again.
 */
final class SingleUseIfConditionTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/SingleUseIfCondition/Cleanup.php';

    private const string FOLDED_FIXTURE = 'tests/Fixtures/SingleUseIfCondition/cleanup-folded.txt';

    #[TimeLimit(seconds: 60, reason: 'A cold cache reads PHP source across app and every installed domain.')]
    public function test_no_if_reads_a_variable_that_only_holds_its_one_condition(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(SingleUseIfConditionScan::class, $folders);
        $faults = [];

        foreach ($findings as $path => $folds) {
            foreach ($folds as $fold) {
                $file = str_replace(base_path().'/', '', $path);
                $faults[] = "{$file}:{$fold['line']} \${$fold['variable']} = {$fold['condition']}";
            }
        }

        $this->assertNoResults($faults, 'Fold them with php tools/refactor inline-if-conditions --apply.');
    }

    public function test_single_conditions_are_found_but_joined_ones_chains_and_variables_read_again_are_not(): void
    {
        $findings = ArchitectureTester::findings(SingleUseIfConditionScan::class, [base_path(self::FIXTURE)]);

        $this->assertSame(['isLink', 'isMissing'], array_column($findings, 'variable'));
    }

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
