<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RefactorToolRegistry;

/**
 * Every architecture rule that judges the project itself, each read from the architecture tester's one walk, which
 * runs while the first architecture test of a process is set up; each rule then judges within the usual two seconds.
 */
final class ArchitectureTest extends TestCase
{
    // Some rules' own tests read the schema of the rebuilt domains.
    use RefreshDatabase;

    /**
     * When the running test began, so its progress line can say how long it took.
     */
    private float $startedAt = 0.0;

    protected function setUp(): void
    {
        $this->startedAt = microtime(true);

        parent::setUp();
    }

    /**
     * Writes one line per finished test into the run's progress file, so a run shows every test as it goes.
     */
    protected function tearDown(): void
    {
        $seconds = number_format(microtime(true) - $this->startedAt, 2);
        $result = $this->status()->isSuccess() ? 'passed' : 'failed';
        ArchitectureTester::notify("Architecture test: {$this->dataName()} {$this->name()} {$seconds}s {$result}");

        parent::tearDown();
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_project_keeps_the_rule(string $validator): void
    {
        // A rule with tests of its own judges the project there, against more than its facts.
        if (ArchitectureTester::validatorFor($validator)->tests()->hasTests()) {
            $this->addToAssertionCount(1);

            return;
        }

        $findings = ArchitectureTester::findingsOf($validator);

        $this->assertNoResults($findings, ArchitectureTester::messageOf($validator));
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    #[TimeLimit(seconds: 60, reason: 'A rule\'s own tests may judge the whole project the way its old test class did.')]
    public function test_the_rule_s_self_tests_pass(string $validator): void
    {
        $failures = ArchitectureTester::validatorFor($validator)->tests()->failures();

        $this->assertSame([], $failures, ArchitectureTester::messageOf($validator));
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_rule_proves_itself(string $validator): void
    {
        $rule = ArchitectureTester::validatorFor($validator);
        $isProven = $rule->tests()->fixtures() !== [] || $rule->tests()->hasTests();

        $this->assertTrue($isProven, "{$validator} has no fixture and no test of its own: write them.");
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_rule_finds_exactly_what_its_fixtures_hold(string $validator): void
    {
        foreach (ArchitectureTester::fixturesOf($validator) as $case) {
            $validatorForCase = $case->configuredValidator ?? ArchitectureTester::validatorFor($validator);
            $found = $validatorForCase->validate(ArchitectureTester::findingsByFile($validatorForCase, self::absolutePaths($case->paths)));

            $this->assertEquals($case->expected, self::relative($found), "Fixture case {$case->name}");
        }
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_rule_s_tool_fixes_its_fixtures(string $validator): void
    {
        $tool = ArchitectureTester::validatorFor($validator)->fixingTool();

        foreach (ArchitectureTester::fixturesOf($validator) as $case) {
            if ($tool === null || $case->leftAfterTool === null) {
                continue;
            }

            $left = self::findingsAfterTool($tool, $validator, $case->paths);

            $this->assertEquals($case->leftAfterTool, self::relative($left), "Tool proof of fixture case {$case->name}");
        }

        $this->addToAssertionCount(1);
    }

    /**
     * @param  class-string<RefactorTool>  $tool
     */
    #[DataProvider('tools')]
    #[TimeLimit(seconds: 60, reason: 'A tool\'s own tests run it over whole trees of fixture files.')]
    public function test_the_tool_s_self_tests_pass(string $tool): void
    {
        $this->assertSame([], $tool::tests()->failures());
    }

    /**
     * @param  class-string<RefactorTool>  $tool
     */
    #[DataProvider('tools')]
    public function test_the_tool_proves_itself(string $tool): void
    {
        $tests = $tool::tests();
        $isProven = $tests->fixtures() !== [] || $tests->hasTests();

        $this->assertTrue($isProven, "{$tool} has no fixture and no test of its own: write them.");
    }

    /**
     * @param  class-string<RefactorTool>  $tool
     */
    #[DataProvider('tools')]
    #[TimeLimit(seconds: 60, reason: 'Each fixture case runs the tool over a tree of fixture files.')]
    public function test_the_tool_changes_its_fixtures_as_recorded(string $tool): void
    {
        foreach ($tool::tests()->fixtures() as $case) {
            $paths = array_map(base_path(...), $case->paths);
            $tree = new CodebaseTree($paths);
            $case->tool->run($tree, new Committer(false), app());

            foreach ($paths as $path) {
                $recorded = ToolFixtureCase::afterPathOf($path);

                $this->assertFileExists($recorded, "Record {$case->name}: php tools/refactor record-tool-fixtures");
                $this->assertSame(file_get_contents($recorded), $tree->codeOf($path), "Fixture case {$case->name}");
            }
        }

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{class-string<RefactorTool>}>
     */
    public static function tools(): iterable
    {
        $location = 0;

        foreach (RefactorToolRegistry::ALL as $name => $tool) {
            if (self::isInShard($location++)) {
                yield $name => [$tool];
            }
        }
    }

    /**
     * @return iterable<string, array{class-string<ArchitectureValidator<mixed>>}>
     */
    public static function validators(): iterable
    {
        $location = 0;

        foreach (ArchitectureTester::validators() as $validator) {
            if (self::isInShard($location++)) {
                yield class_basename($validator) => [$validator];
            }
        }
    }

    /**
     * Whether the rule or tool at this place belongs to this process: a run split over several processes names each
     * one's share as ARCHITECTURE_SHARD=<number>/<count>, since a test runner gives one test class to one process.
     */
    private static function isInShard(int $location): bool
    {
        $shard = (string) getenv('ARCHITECTURE_SHARD');

        if (! str_contains($shard, '/')) {
            return true;
        }

        [$number, $count] = array_map(intval(...), explode('/', $shard, 2));

        return $location % $count === $number - 1;
    }

    /**
     * The findings with the project's own folder taken off every path in them, as fixture cases write them.
     */
    private static function relative(mixed $value): mixed
    {
        $prefix = base_path().'/';

        if (is_string($value) && str_starts_with($value, $prefix)) {
            return substr($value, strlen($prefix));
        }

        if (is_string($value)) {
            return $value;
        }

        return is_array($value) ? array_map(self::relative(...), $value) : $value;
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function absolutePaths(array $paths): array
    {
        return array_map(base_path(...), $paths);
    }
}
