<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Generator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Engine\PackageFixtureRun;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ChangedCode;
use Tests\Architecture\Support\ShippedMigrationList;
use Tests\Support\KeepsMigratedDatabase;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\ScanCache\WalkTimer;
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
    use KeepsMigratedDatabase;

    /**
     * The most files outside its fixtures the proof of a rule reads: the one a rule may name beside them.
     */
    private const int MOST_OTHER_FILES = 1;

    /**
     * From how many seconds a rule that judges changed files is named as slow.
     */
    private const float SLOW_SECONDS = 2;

    /**
     * When the running test began, so its progress line can say how long it took.
     */
    private float $startedAt = 0.0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        $this->startedAt = microtime(true);

        parent::setUp();
    }

    /**
     * Writes one line per finished test into the run's progress file, so a run shows every test as it goes.
     */
    #[Override]
    protected function tearDown(): void
    {
        $seconds = number_format(microtime(true) - $this->startedAt, 2);
        $result = $this->status()->isSuccess() ? 'passed' : 'failed';

        CodeValidatorRegistry::notify("Architecture test: {$this->dataName()} {$this->name()} {$seconds}s {$result}");

        parent::tearDown();
    }

    /**
     * A rule with tests of its own judges the project there, against more than its facts; any other by its findings.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    #[TimeLimit(seconds: 60, reason: 'A rule\'s own tests may judge the whole project.')]
    public function test_the_project_keeps_the_rule(string $validator): void
    {
        $tests = CodeValidatorRegistry::validatorFor($validator)->tests();
        $message = CodeValidatorRegistry::messageOf($validator);

        if ($tests->hasTests()) {
            $this->assertSame([], $tests->failures(), $message);

            return;
        }

        $this->assertNoResults(CodeValidatorRegistry::findingsOf($validator), $message);
    }

    /**
     * The changed files of an affected run keep every rule that judges a file apart, and no other file is read. The
     * rules that compare files need the whole project: they judge it before it is published.
     */
    #[TimeLimit(seconds: 60, reason: 'One test judges the changed files by every rule.')]
    public function test_the_changed_files_keep_every_rule(): void
    {
        $changed = self::changedFiles();
        $broken = [];

        $judging = CodeValidatorRegistry::judgingApart(self::absolutePaths($changed));

        CodeValidatorRegistry::notify(sprintf(
            'Architecture: %d rules judge the %d changed files; the %d that compare files wait for the whole project',
            count($judging),
            count($changed),
            CodeValidatorRegistry::comparingCount(),
        ));

        foreach ($judging as $validator) {
            $judged = microtime(true);
            $found = self::changedFindingsOf($validator, $changed);

            WalkTimer::add('judge '.class_basename($validator), $judged);
            self::nameWhenSlow($validator, microtime(true) - $judged);

            if ($found !== []) {
                $broken[class_basename($validator)] = [CodeValidatorRegistry::messageOf($validator), ...$found];
            }
        }

        foreach (WalkTimer::lines(10) as $line) {
            CodeValidatorRegistry::notify("Architecture judge time: {$line}");
        }

        $known = self::absolutePaths([...$changed, ShippedMigrationList::PATH]);
        $others = array_values(array_diff(ScanCache::openedPaths(), $known));

        $this->assertSame([], $others, 'The check of a change reads the changed files alone.');
        $this->assertSame([], $broken);
    }

    /**
     * Names a rule that took long at once, so a run that is cut off by its time limit still says which one it was.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     */
    private static function nameWhenSlow(string $validator, float $seconds): void
    {
        if ($seconds >= self::SLOW_SECONDS) {
            $line = sprintf('Architecture slow rule: %s %.1fs', class_basename($validator), $seconds);

            CodeValidatorRegistry::notify($line);
        }
    }

    /**
     * What one rule finds about the changed lines.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @param  list<string>  $changed
     * @return list<string>
     */
    private static function changedFindingsOf(string $validator, array $changed): array
    {
        $found = CodeValidatorRegistry::findingsIn($validator, self::absolutePaths($changed));
        $findings = self::resultsNaming($found, $changed);

        $code = ChangedCode::ofRun($changed);
        $kept = [];

        foreach ($findings as $finding) {
            $text = is_string($finding)
                ? $finding
                : (string) json_encode($finding, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $kept[] = $code->findingIn($text);
        }

        return array_values(array_filter($kept));
    }

    /**
     * A rule has a fixture or a test of its own, finds in each fixture exactly what the fixture says, and its tool
     * leaves there what the fixture says.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_rule_proves_itself(string $validator): void
    {
        $rule = CodeValidatorRegistry::validatorFor($validator);
        $cases = CodeValidatorRegistry::fixturesOf($validator);
        $isProven = $cases !== [] || $rule->tests()->hasTests();

        $this->assertTrue($isProven, "{$validator} has no fixture and no test of its own: write them.");

        $opened = ScanCache::openedPaths();

        foreach ($cases as $case) {
            $ruleOfCase = $case->configuredValidator ?? $rule;
            $found = $ruleOfCase->validate(
                CodeValidatorRegistry::findingsByFile($ruleOfCase, self::absolutePaths($case->paths)),
            );

            $this->assertEquals($case->expected, self::relative($found), "Fixture case {$case->name}");
            $this->assertToolFixes($case, $validator, $rule->fixingTool());
        }

        $others = array_filter(
            array_diff(ScanCache::openedPaths(), $opened),
            static fn (string $path): bool => ! str_contains($path, '/tests/Fixtures/'),
        );

        $this->assertLessThanOrEqual(self::MOST_OTHER_FILES, count($others), 'The proof of a rule reads its fixtures alone.');
    }

    /**
     * A tool has a fixture or a test of its own, its tests pass, and it changes each fixture as recorded.
     *
     * @param  class-string<RefactorTool>  $tool
     */
    #[DataProvider('tools')]
    #[TimeLimit(seconds: 60, reason: 'A tool runs over whole trees of fixture files.')]
    public function test_the_tool_proves_itself(string $tool): void
    {
        $tests = $tool::tests();
        $isProven = $tests->fixtures() !== [] || $tests->hasTests();

        $this->assertTrue($isProven, "{$tool} has no fixture and no test of its own: write them.");
        $this->assertSame([], $tests->failures());

        foreach ($tests->fixtures() as $case) {
            $this->assertChangesAsRecorded($case);
        }
    }

    /**
     * The rule's tool leaves in the fixture what the case says it leaves, where the case says so.
     *
     * @param  FixtureCase  $case
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @param  RefactorTool|null  $tool
     */
    private function assertToolFixes(FixtureCase $case, string $validator, RefactorTool|null $tool = null): void
    {
        if ($tool === null || $case->leftAfterTool === null) {
            return;
        }

        $left = self::findingsAfterTool($tool, $validator, $case->paths);

        $this->assertEquals($case->leftAfterTool, self::relative($left), "Tool proof of fixture case {$case->name}");
    }

    /**
     * The tool leaves each file of the case as its copy in the after folder holds it.
     */
    private function assertChangesAsRecorded(ToolFixtureCase $case): void
    {
        foreach ($case->packageFolder as $folder) {
            $this->assertEquals(
                PackageFixtureRun::contentsOf(base_path("{$folder}/after")),
                PackageFixtureRun::of($case->tool, base_path("{$folder}/before"), app()),
                "Fixture case {$case->name}",
            );

            return;
        }

        $paths = array_map(base_path(...), $case->paths);
        $tree = new CodebaseTree($paths);

        $case->tool->run($tree, new Committer(false), app());

        $created = array_map(base_path(...), $case->createdPaths);

        foreach ([...$paths, ...$created] as $path) {
            $recorded = ToolFixtureCase::afterPathOf($path);

            $this->assertFileExists($recorded, "Record {$case->name}: php tools/refactor record-tool-fixtures");
            $written = $tree->codeOf($path)->getOrElse('');

            $this->assertSame(file_get_contents($recorded), $written, "Fixture case {$case->name}");
        }
    }

    /**
     * @return Generator<string, array{class-string<RefactorTool>}>
     */
    public static function tools(): Generator
    {
        $location = 0;

        foreach (RefactorToolRegistry::ALL as $name => $tool) {
            if (self::isInShard($location++)) {
                yield $name => [$tool];
            }
        }
    }

    /**
     * @return Generator<string, array{class-string<CodeValidator<mixed>>}>
     */
    public static function validators(): Generator
    {
        $location = 0;

        foreach (CodeValidatorRegistry::validators() as $validator) {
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

        if (is_array($value)) {
            return array_map(self::relative(...), $value);
        }

        return $value;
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
