<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use Illuminate\Container\Container;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\TestHome;
use Tools\Refactoring\PHP\Tools\Tests\TestSectionWriter;

/**
 * Lays out the fixtures and tests sections of every architecture rule, and moves each old rule test in.
 */
final class RuleTestSectionWriter extends TestSectionWriter
{
    // ----------[ Steps ]----------

    protected function home(): TestHome
    {
        return TestHome::rules();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests: a tiny project whose rule folder holds a listed rule, an unlisted rule, an abstract rule and a
     * class that is no rule.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string RULES = 'tests/Architecture/Validators/';

            private const string EMPTY_TESTS = "    // ----------[ Tests ]----------\n\n"
                ."    /**\n"
                ."     * Its own tests, for what its fixtures cannot say: none written yet.\n"
                ."     */\n"
                ."    public function tests(): ArchitectureValidatorTestCase\n"
                ."    {\n"
                ."        return new class(\$this) extends ArchitectureValidatorTestCase {};\n"
                ."    }\n"
                ."}\n";

            public function test_a_listed_rule_without_tests_gets_a_rule_divider_and_empty_tests(): void
            {
                $codes = $this->codesAfterRun();

                $code = $codes['SampleRule.php'];

                $this->assertStringContainsString(
                    "use Tests\\Architecture\\Engine\\ArchitectureValidator;\nuse Tests\\Architecture\\Engine\\ArchitectureValidatorTestCase;\n",
                    $code,
                );
                $this->assertStringContainsString("{\n    // ----------[ Rule ]----------\n\n    public function key(): string", $code);
                $this->assertStringEndsWith("    }\n\n".self::EMPTY_TESTS, $code);
                $this->assertStringNotContainsString('[ Fixtures ]', $code);
            }

            public function test_an_unlisted_rule_gets_empty_tests_without_a_rule_divider(): void
            {
                $codes = $this->codesAfterRun();

                $code = $codes['UnlistedRule.php'];

                $this->assertStringNotContainsString('[ Rule ]', $code);
                $this->assertStringEndsWith("    }\n\n".self::EMPTY_TESTS, $code);
            }

            public function test_an_abstract_rule_and_a_class_that_is_no_rule_are_left_alone(): void
            {
                $codes = $this->codesAfterRun();

                $this->assertSame(['SampleRule.php', 'UnlistedRule.php'], array_keys($codes));
            }

            /**
             * The code of each file the tool changed, by file name, sorted.
             *
             * @return array<string, string>
             */
            private function codesAfterRun(): array
            {
                $root = (string) realpath(base_path('tests/Fixtures/RefactorTools/RuleTestSections/project'));
                $names = [
                    'SampleRule',
                    'UnlistedRule',
                    'BaseRule',
                    'PlainHelper',
                ];
                $paths = array_map(fn (string $name): string => (string) realpath("{$root}/".self::RULES."{$name}.php"), $names);
                $tree = new CodebaseTree($paths, $root);

                new RuleTestSectionWriter()->run($tree, new Committer(false), new Container());

                $codes = [];

                foreach ($tree->touchedFiles() as $file) {
                    $codes[basename($file->path)] = $file->committedCode();
                }

                ksort($codes);

                return $codes;
            }
        };
    }
}
