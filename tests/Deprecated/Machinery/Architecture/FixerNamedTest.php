<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\TextMentionScan;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tools\Refactoring\PHP\Support\RefactorTools;

/**
 * A refactoring tool that fixes what an architecture test finds names that test in its doc comment, and the test names
 * the tool's command in what it says, so a failure names the command that fixes it.
 */
final class FixerNamedTest extends TestCase
{
    private const string TOOLS = 'tools/refactoring';

    private const string TESTS = 'tests/Architecture';

    private const string FIX = 'Name the tool in the test\'s failure message, as "php tools/refactor <tool>":';

    private const string FIXTURES = 'tests/Deprecated/Fixtures/FixerNames';

    public function test_a_test_that_does_not_name_its_fixer_is_found(): void
    {
        $findings = self::findingsIn(self::FIXTURES.'/tools', self::FIXTURES.'/tests');

        $this->assertSame([self::findingOf('NotesNamedTest', self::TOOLS.'/tidy-notes.php')], $findings);
    }

    public function test_every_test_a_fixer_names_names_the_fixer(): void
    {
        $findings = self::findingsIn(self::TOOLS, self::TESTS);

        $this->assertNoResults($findings, self::FIX."\n".implode("\n", $findings));
    }

    /**
     * Each test a tool's doc names that does not name the tool's command.
     *
     * @return list<string>
     */
    private static function findingsIn(string $tools, string $tests): array
    {
        $findings = [];

        foreach (self::namedTestsByTool($tools, $tests) as $command => $named) {
            foreach ($named as $test) {
                if (! self::mentions("{$tests}/{$test}.php", $command)) {
                    $findings[] = self::findingOf($test, $command);
                }
            }
        }

        return $findings;
    }

    /**
     * Each tool with the architecture tests its doc comment names, by the command that runs it: a script by its path, a
     * refactor tool in Tools by `tools/refactor <name>`.
     *
     * @return array<string, list<string>>
     */
    private static function namedTestsByTool(string $tools, string $tests): array
    {
        $named = [];
        $files = [
            ...DomainFileReader::pathsMatching(base_path("{$tools}/*.php")),
            ...DomainFileReader::pathsMatching(base_path("{$tools}/PHP/Tools/*.php")),
        ];

        foreach (ArchitectureTester::findingsByFile(TextMentionScan::class, $files) as $path => $texts) {
            $comments = array_filter($texts, static fn (string $text) => str_starts_with($text, '/**'));
            preg_match_all('/\b([A-Z][A-Za-z]+Test)\b/', implode("\n", $comments), $found);
            $existing = array_filter(array_unique($found[1]), fn (string $test) => is_file(base_path("{$tests}/{$test}.php")));

            if ($existing !== []) {
                $named[self::commandOf($path)] = array_values($existing);
            }
        }

        return $named;
    }

    private static function mentions(string $testFile, string $command): bool
    {
        $texts = ArchitectureTester::findingsByFile(TextMentionScan::class, [base_path($testFile)]);
        $all = implode("\n", array_merge([], ...array_values($texts)));

        return str_contains($all, $command);
    }

    /**
     * How the tool in the file is run: `tools/refactor <name>` for a refactor tool, its path for a script.
     */
    private static function commandOf(string $path): string
    {
        $class = 'Tools\\Refactoring\\PHP\\Tools\\'.basename($path, '.php');
        $name = array_search($class, RefactorTools::ALL, true);

        if (is_string($name)) {
            return "tools/refactor {$name}";
        }

        return self::TOOLS.'/'.basename($path);
    }

    private static function findingOf(string $test, string $command): string
    {
        return "{$test} does not name {$command}";
    }
}
