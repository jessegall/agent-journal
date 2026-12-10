<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A test of what crosses the wire lives in tests/Wire and says so with #[OverTheWire]; every test there says so too. No
 * test file still calls a mock by its old name. Each fault is "rule<TAB>path<TAB>fault"; the fixtures and the files
 * that state these rules are not judged.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class WireTestsValidator extends ArchitectureValidator
{
    public const string PLACEMENT = 'placement';

    public const string OLD_NAME_RULE = 'old-name';

    /**
     * The old name in each form it took; the recorded device code of the Codex recordings is recorded data.
     */
    private const string OLD_NAME = '/(?<![A-Za-z])(stand-in|Stand-in|StandIn|standin|standIn)(?![a-z])|[a-z]StandIn/';

    private const string MARK = '#[OverTheWire]';

    private const array NOT_JUDGED = [
        'tests/Fixtures/',
        'tests/Machinery/Architecture/WireTestsTest.php',
        'tests/Architecture/Validators/WireTestsValidator.php',
    ];

    public function key(): string
    {
        return 'wire-tests:1';
    }

    /**
     * @return non-empty-list<string>
     */
    public function fileNames(): array
    {
        return ['*'];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('tests')];
    }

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
            $faults[] = self::PLACEMENT."\t{$path}\tis marked outside tests/Wire";
        }

        if ($isInWire && str_ends_with($path, 'Test.php') && ! $isMarked) {
            $faults[] = self::PLACEMENT."\t{$path}\tis in tests/Wire without the mark";
        }

        if (self::regexMatch(self::OLD_NAME, $file->code) === 1) {
            $faults[] = self::OLD_NAME_RULE."\t{$path}\tcalls a mock by its old name";
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Move a test over the wire into tests/Wire and mark every test there #[OverTheWire]; '
            .'call a mock a mock.';
    }
}
