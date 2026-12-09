<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\TextMentionScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A refactoring tool that fixes what an architecture test finds names that test in its doc comment, and the test names
 * the tool's command in what it says, so a failure names the command that fixes it.
 */
final class FixerNamedTest extends TestCase
{
    private const string TOOLS = 'tools/refactoring';

    private const string TESTS = 'tests/Architecture';

    private const string FIX = 'Name the tool in the test\'s failure message, as "php tools/refactoring/<tool>.php":';

    private const string FIXTURES = 'tests/Fixtures/FixerNames';

    public function test_a_test_that_does_not_name_its_fixer_is_found(): void
    {
        $findings = self::findingsIn(self::FIXTURES.'/tools', self::FIXTURES.'/tests');

        $this->assertSame([self::findingOf('NotesNamedTest', 'tidy-notes')], $findings);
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

        foreach (self::namedTestsByTool($tools, $tests) as $tool => $named) {
            foreach ($named as $test) {
                if (! self::mentions("{$tests}/{$test}.php", self::TOOLS."/{$tool}.php")) {
                    $findings[] = self::findingOf($test, $tool);
                }
            }
        }

        return $findings;
    }

    /**
     * Each tool with the architecture tests its doc comment names, by the tool's file name.
     *
     * @return array<string, list<string>>
     */
    private static function namedTestsByTool(string $tools, string $tests): array
    {
        $named = [];
        $files = DomainFileReader::pathsMatching(base_path("{$tools}/*.php"));

        foreach (ArchitectureTester::findingsByFile(TextMentionScan::class, $files) as $path => $texts) {
            $comments = array_filter($texts, static fn (string $text) => str_starts_with($text, '/**'));
            preg_match_all('/\b([A-Z][A-Za-z]+Test)\b/', implode("\n", $comments), $found);
            $existing = array_filter(array_unique($found[1]), fn (string $test) => is_file(base_path("{$tests}/{$test}.php")));

            if ($existing !== []) {
                $named[basename($path, '.php')] = array_values($existing);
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

    private static function findingOf(string $test, string $tool): string
    {
        return "{$test} does not name tools/refactoring/{$tool}.php";
    }
}
