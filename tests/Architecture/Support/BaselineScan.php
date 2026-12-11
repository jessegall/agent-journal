<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every string in a file that names a baseline file, such as 'tests/Architecture/Support/x-baseline.json': a list of
 * known faults a test would let through. NoBaselineTest reads it.
 *
 * @extends ArchitectureValidator<array{line: int, text: string}>
 */
final readonly class BaselineScan extends ArchitectureValidator
{
    /**
     * A file name that holds the word, such as resolver-shape-baseline.json.
     */
    private const string BASELINE_FILE = '/baseline[^\/\s]*\.(json|txt)$/i';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'baselines-2';
    }

    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '/BaselineScan.php')) {
            return [];
        }

        $strings = NodeIndex::findInstanceOf($file->statements, String_::class);
        $found = [];

        foreach ($strings as $string) {
            if (self::regexMatch(self::BASELINE_FILE, $string->value) === 1) {
                $found[] = ['line' => $string->getStartLine(), 'text' => $string->value];
            }
        }

        return $found;
    }

    // ----------[ Tests ]----------

    /**
     * No architecture test keeps a baseline: a list of known faults written down as allowed is wrong code kept, so every
     * test fails on every place it finds. It fails on any test code that names a baseline file.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('no architecture test keeps a baseline', ['tests/Deprecated/Fixtures/Baselines'], [['line' => 12, 'text' => 'tests/Architecture/Support/fixture-baseline.json']]), new FixtureCase('a string that names a baseline is found and another string is not', ['tests/Deprecated/Fixtures/Baselines/BaselineReadingValidator.php', 'tests/Deprecated/Fixtures/Baselines'], [['line' => 12, 'text' => 'tests/Architecture/Support/fixture-baseline.json']])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/Baselines';

            public function test_a_string_that_names_a_baseline_is_found_and_another_string_is_not(): void
            {
                $this->assertSame(
                    ['tests/Deprecated/Fixtures/Baselines/BaselineReadingValidator.php:12'],
                    self::baselinesIn([base_path(self::FIXTURES)]),
                );
            }

            #[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the architecture tests and the test support.')]
            public function test_no_architecture_test_keeps_a_baseline(): void
            {
                $this->assertNoResults(self::baselinesIn([base_path('tests/Architecture'), base_path('tests/Support')]));
            }

            /**
             * Where each string that names a baseline stands, as file and line from the project root.
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function baselinesIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(BaselineScan::class, $folders) as $path => $findings) {
                    foreach ($findings as $finding) {
                        $found[] = str_replace(base_path().'/', '', $path).':'.$finding['line'];
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
