<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RefactorTools;

/**
 * Every architecture rule that judges the project itself, each read from the architecture tester's one walk, which
 * runs while the first architecture test of a process is set up; each rule then judges within the usual two seconds.
 */
final class ArchitectureTest extends TestCase
{
    // Some rules' own tests read the schema, as their old test classes did.
    use RefreshHookDatabase;

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_project_keeps_the_rule(string $validator): void
    {
        // A rule with tests of its own judges the project there, against more than its facts.
        if (ArchitectureTester::validatorFor($validator)->tests() !== null) {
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
    public function test_the_rule_s_own_tests_pass(string $validator): void
    {
        $tests = ArchitectureTester::validatorFor($validator)->tests();
        $failures = $tests === null ? [] : $tests->failures();

        $this->assertSame([], $failures, ArchitectureTester::messageOf($validator));
    }

    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_rule_finds_exactly_what_its_fixtures_hold(string $validator): void
    {
        foreach (ArchitectureTester::fixturesOf($validator) as $case) {
            $judge = $case->judge ?? ArchitectureTester::validatorFor($validator);
            $found = $judge->validate(ArchitectureTester::findingsByFile($judge, self::absolutePaths($case->paths)));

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
    public function test_the_tool_s_own_tests_pass(string $tool): void
    {
        $tests = $tool::tests();
        $failures = $tests === null ? [] : $tests->failures();

        $this->assertSame([], $failures);
    }

    /**
     * @return iterable<string, array{class-string<RefactorTool>}>
     */
    public static function tools(): iterable
    {
        foreach (RefactorTools::ALL as $name => $tool) {
            yield $name => [$tool];
        }
    }

    /**
     * @return iterable<string, array{class-string<ArchitectureValidator<mixed>>}>
     */
    public static function validators(): iterable
    {
        foreach (ArchitectureTester::validators() as $validator) {
            yield class_basename($validator) => [$validator];
        }
    }

    /**
     * The findings with the project's own folder taken off every path in them, as fixture cases write them.
     */
    private static function relative(mixed $value): mixed
    {
        if (is_string($value)) {
            return str_replace(base_path().'/', '', $value);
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
