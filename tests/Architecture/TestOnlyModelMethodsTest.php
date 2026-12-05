<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolFileScan;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * No public model method is called only by tests: such a method is a second copy of behaviour the application no
 * longer uses. tools/refactoring/test-only-methods.php finds them; the ones already known wait in
 * tools/refactoring/naming/test-only-model-methods.txt for their own decision, so only a new one fails.
 */
#[TimeLimit(seconds: 30, reason: 'A cold scan cache reads every PHP file of the application and its tests.')]
final class TestOnlyModelMethodsTest extends TestCase
{
    private const string HOW_TO_FIX = 'Only tests call these model methods: ';

    public function test_no_new_model_method_is_called_only_by_tests(): void
    {
        $faults = $this->faultsOfMethodsOnlyTestsName();

        $this->assertNoResults($faults, self::HOW_TO_FIX.implode("\n", $faults));
    }

    /**
     * @return list<string>
     */
    private function faultsOfMethodsOnlyTestsName(): array
    {
        ToolFileScan::load('test-only-methods.php');
        $folders = testOnlyFolders(base_path());
        $methods = self::toolFindings('test-only-methods.php', 'modelOwnMethodsIn', self::modelPaths());
        $applicationNames = $this->namesUnder($folders['application']);
        $testNames = $this->namesUnder($folders['tests']);

        return testOnlyMethodFaults($methods, $applicationNames, $testNames, knownTestOnlyMethods(base_path()));
    }

    /**
     * Every member name the PHP files under the folders mention, as a set.
     *
     * @param  list<string>  $folders
     * @return array<string, true>
     */
    private function namesUnder(array $folders): array
    {
        $scan = ToolFileScan::text('test-only-methods.php', 'namedMembersIn');
        $namesByFile = self::scannedFindings($scan, $folders);
        $names = array_merge([], ...array_values($namesByFile));

        return array_fill_keys($names, true);
    }
}
