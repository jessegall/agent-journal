<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Architecture;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every string in a file that names a baseline file, such as 'tests/Architecture/Support/x-baseline.json': a list of
 * known faults a test would let through. NoBaselineTest reads it.
 *
 * @extends CodeValidator<array{line: int, text: string}>
 */
final readonly class BaselineScan extends CodeValidator
{
    /**
     * A file name that holds the word, such as resolver-shape-baseline.json.
     */
    private const string BASELINE_FILE = '/baseline[^\/\s]*\.(json|txt)$/i';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'baselines-2';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '/BaselineScan.php')) {
            return [];
        }

        $strings = NodeIndex::findInstanceOf($file->statements, String_::class);
        $found = [];

        foreach ($strings as $string) {
            if (self::regexMatch(self::BASELINE_FILE, $string->value) === 1) {
                $found[] = [
                    'line' => $string->getStartLine(),
                    'text' => $string->value,
                ];
            }
        }

        return $found;
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('no architecture test keeps a baseline', ['tests/Fixtures/Baselines'], [[
                        'line' => 12,
                        'text' => 'tests/Architecture/Support/fixture-baseline.json',
                    ]]),
                    new FixtureCase('a string that names a baseline is found and another string is not', [
                        'tests/Fixtures/Baselines/BaselineReadingValidator.php',
                        'tests/Fixtures/Baselines',
                    ], [[
                        'line' => 12,
                        'text' => 'tests/Architecture/Support/fixture-baseline.json',
                    ]]),
                ];
            }

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/Baselines';

            public function test_a_string_that_names_a_baseline_is_found_and_another_string_is_not(): void
            {
                $this->assertSame(
                    ['tests/Fixtures/Baselines/BaselineReadingValidator.php:12'],
                    self::baselinesIn([base_path(self::FIXTURES)]),
                );
            }

            #[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the architecture tests and the test support.')]
            public function test_no_architecture_test_keeps_a_baseline(): void
            {
                $this->assertNoResults(self::baselinesIn([
                    base_path('tests/Architecture'),
                    base_path('tests/Support'),
                ]));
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

                foreach (CodeValidatorRegistry::findingsInFolders(
                    BaselineScan::class,
                    $folders,
                ) as $path => $findings) {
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
