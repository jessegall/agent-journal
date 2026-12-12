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
 * Lays out the fixtures and tests sections of every refactor tool, and moves each old tool test in.
 */
final class ToolTestSectionWriter extends TestSectionWriter
{
    // ----------[ Steps ]----------

    protected function home(): TestHome
    {
        return TestHome::tools();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests: a tiny project whose tool folder holds a listed tool, an unlisted tool, an abstract tool and a
     * class that is no tool.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string TOOLS = 'tools/refactoring/PHP/Tools/';

            private const string EMPTY_TESTS = "    // ----------[ Tests ]----------\n\n"
                ."    /**\n"
                ."     * Its own tests, for what its fixtures cannot say: none written yet.\n"
                ."     */\n"
                ."    public static function tests(): RefactorToolTestCase\n"
                ."    {\n"
                ."        return new class extends RefactorToolTestCase {};\n"
                ."    }\n"
                ."}\n";

            public function test_a_listed_tool_without_tests_gets_a_steps_divider_and_empty_tests(): void
            {
                $codes = $this->codesAfterRun();

                $code = $codes['SampleTool.php'];

                $this->assertStringContainsString(
                    "use Tools\\Refactoring\\PHP\\Support\\RefactorTool;\nuse Tests\\Architecture\\Engine\\RefactorToolTestCase;\n",
                    $code,
                );
                $this->assertStringContainsString("{\n    // ----------[ Steps ]----------\n\n    protected function steps(): array", $code);
                $this->assertStringEndsWith("    }\n\n".self::EMPTY_TESTS, $code);
                $this->assertStringNotContainsString('[ Fixtures ]', $code);
            }

            public function test_an_unlisted_tool_gets_empty_tests_without_a_steps_divider(): void
            {
                $codes = $this->codesAfterRun();

                $code = $codes['UnlistedTool.php'];

                $this->assertStringNotContainsString('[ Steps ]', $code);
                $this->assertStringEndsWith("    }\n\n".self::EMPTY_TESTS, $code);
            }

            public function test_an_abstract_tool_and_a_class_that_is_no_tool_are_left_alone(): void
            {
                $codes = $this->codesAfterRun();

                $this->assertSame(['SampleTool.php', 'UnlistedTool.php'], array_keys($codes));
            }

            /**
             * The code of each file the tool changed, by file name, sorted.
             *
             * @return array<string, string>
             */
            private function codesAfterRun(): array
            {
                $root = (string) realpath(base_path('tests/Fixtures/RefactorTools/ToolTestSections/project'));
                $names = [
                    'SampleTool',
                    'UnlistedTool',
                    'BaseTool',
                    'PlainHelper',
                ];
                $paths = array_map(fn (string $name): string => (string) realpath("{$root}/".self::TOOLS."{$name}.php"), $names);
                $tree = new CodebaseTree($paths, $root);

                new ToolTestSectionWriter()->run($tree, new Committer(false), new Container());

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
