<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Container\Container;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\Tests\TestSectionWriter;

/**
 * The tests every test section writer shares, run on its fixture project of a listed, an unlisted and an abstract
 * class and one that is no owner of tests.
 */
abstract class TestSectionWriterTestCase extends RefactorToolTestCase
{
    public function test_a_listed_class_without_tests_gets_a_body_divider_and_empty_tests(): void
    {
        $codes = $this->codesAfterRun();
        $noun = $this->classNoun();

        $code = $codes["Sample{$noun}.php"];

        $this->assertStringContainsString($this->expectedImports(), $code);
        $this->assertStringContainsString($this->expectedOpening(), $code);
        $this->assertStringEndsWith("    }\n\n".$this->emptyTests(), $code);
        $this->assertStringNotContainsString('[ Fixtures ]', $code);
    }

    public function test_an_unlisted_class_gets_empty_tests_without_a_body_divider(): void
    {
        $codes = $this->codesAfterRun();
        $noun = $this->classNoun();

        $code = $codes["Unlisted{$noun}.php"];

        $this->assertStringNotContainsString($this->bodyDivider(), $code);
        $this->assertStringEndsWith("    }\n\n".$this->emptyTests(), $code);
    }

    public function test_an_abstract_class_and_a_class_that_is_no_owner_are_left_alone(): void
    {
        $codes = $this->codesAfterRun();
        $noun = $this->classNoun();

        $this->assertSame(["Sample{$noun}.php", "Unlisted{$noun}.php"], array_keys($codes));
    }

    /**
     * The tool under test.
     */
    abstract protected function tool(): TestSectionWriter;

    /**
     * The fixture project, from the project root.
     */
    abstract protected function fixtureRoot(): string;

    /**
     * The folder of the fixture classes, from the fixture project, ending in a slash.
     */
    abstract protected function classFolder(): string;

    /**
     * The word every fixture class name ends in, such as Rule.
     */
    abstract protected function classNoun(): string;

    /**
     * The imports a class that gets empty tests holds afterwards.
     */
    abstract protected function expectedImports(): string;

    /**
     * The opening of a listed class afterwards: its body divider and its first member.
     */
    abstract protected function expectedOpening(): string;

    /**
     * The mark of the body divider, such as [ Rule ].
     */
    abstract protected function bodyDivider(): string;

    /**
     * The empty tests section a class gets, to the end of its file.
     */
    abstract protected function emptyTests(): string;

    /**
     * The code of each file the tool changed, by file name, sorted.
     *
     * @return array<string, string>
     */
    private function codesAfterRun(): array
    {
        $root = (string) realpath(base_path($this->fixtureRoot()));
        $noun = $this->classNoun();

        $names = [
            "Sample{$noun}",
            "Unlisted{$noun}",
            "Base{$noun}",
            'PlainHelper',
        ];

        $paths = array_map(fn (string $name): string => $this->pathOf($root, $name), $names);
        $tree = new CodebaseTree($paths, $root);

        $this->tool()->run($tree, new Committer(false), new Container());

        $codes = [];

        foreach ($tree->touchedFiles() as $file) {
            $codes[basename($file->path)] = $file->committedCode();
        }

        ksort($codes);

        return $codes;
    }

    /**
     * The real path of a fixture class.
     */
    private function pathOf(string $root, string $name): string
    {
        $folder = $this->classFolder();

        return (string) realpath("{$root}/{$folder}{$name}.php");
    }
}
