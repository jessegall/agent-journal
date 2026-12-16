<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A test of what crosses the wire lives in tests/Wire and says so with #[OverTheWire]; every test there says so too. No
 * test file still calls a mock by its old name. Each fault is "rule<TAB>path<TAB>fault"; the fixtures and the files
 * that state these rules are not judged.
 *
 * @extends CodeValidator<string>
 */
final readonly class WireTestsValidator extends CodeValidator
{
    /**
     * The position.
     */
    public const string POSITION = 'placement';

    /**
     * The old name rule.
     */
    public const string OLD_NAME_RULE = 'old-name';

    /**
     * The old name in each form it took; the recorded device code of the Codex recordings is recorded data.
     */
    private const string OLD_NAME = '/(?<![A-Za-z])(stand-in|Stand-in|StandIn|standin|standIn)(?![a-z])|[a-z]StandIn/';

    /**
     * The mark.
     */
    private const string MARK = '#[OverTheWire]';

    /**
     * The not judged.
     */
    private const array NOT_JUDGED = [
        'tests/Fixtures/',
        'tests/Machinery/Architecture/WireTestsTest.php',
        'tests/Architecture/Validators/Tests/WireTestsValidator.php',
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'wire-tests:1';
    }

    #[Override]
    public function fileNames(): array
    {
        return [
            '*',
        ];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('tests'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (array_any(self::NOT_JUDGED, fn (string $skipped) => str_starts_with($path, $skipped))) {
            return [];
        }

        $isMarked = str_contains($file->code, self::MARK);
        $isInWire = str_starts_with($path, 'tests/Wire/');
        $faults = [];

        if ($isMarked && ! $isInWire) {
            $faults[] = self::POSITION."\t{$path}\tis marked outside tests/Wire";
        }

        if ($isInWire && str_ends_with($path, 'Test.php') && ! $isMarked) {
            $faults[] = self::POSITION."\t{$path}\tis in tests/Wire without the mark";
        }

        if (self::regexMatch(self::OLD_NAME, $file->code) === 1) {
            $faults[] = self::OLD_NAME_RULE."\t{$path}\tcalls a mock by its old name";
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Move a test over the wire into tests/Wire and mark every test there #[OverTheWire]; '
            .'call a mock a mock.';
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The how to move.
             */
            private const string HOW_TO_MOVE = 'Move a test over the wire into tests/Wire and mark every test there #[OverTheWire]:';

            /**
             * The how to name.
             */
            private const string HOW_TO_NAME = 'Call a mock a mock, never by its old name:';

            public function test_every_test_over_the_wire_lives_in_tests_wire_and_every_test_there_says_so(): void
            {
                $this->assertNoResults(self::faultsOf(WireTestsValidator::POSITION), self::HOW_TO_MOVE);
            }

            public function test_no_test_file_calls_a_mock_by_its_old_name(): void
            {
                $this->assertNoResults(self::faultsOf(WireTestsValidator::OLD_NAME_RULE), self::HOW_TO_NAME);
            }

            /**
             * The project's faults of one rule, as "path fault".
             *
             * @param  string  $rule
             * @return list<string>
             */
            private static function faultsOf(string $rule): array
            {
                $faults = CodeValidatorRegistry::findingsOf(WireTestsValidator::class);
                $ofRule = array_filter($faults, fn (string $fault) => str_starts_with($fault, "{$rule}\t"));

                return array_values(array_map(fn (string $fault) => substr($fault, strlen($rule) + 1), $ofRule));
            }
        };
    }
}
