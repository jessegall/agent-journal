<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\JournalReferenceScan;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A comment, a string or a guideline says its reason in plain words: it never points at this project's own rules,
 * tasks, documents, plans, messages or owner decisions by number, which someone else opening the code does not have.
 * Each fault is "path:line"; the fixtures that hold samples are not judged.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class JournalReferenceValidator extends ArchitectureValidator
{
    private const array FOLDERS = [
        'app', 'domain', 'tests', 'tools', 'scripts', '.docker', 'resources', 'config', 'database', '.ai/guidelines',
    ];

    private const array NOT_JUDGED = [
        'tests/Deprecated/Fixtures/JournalReferences/',
        'tests/Architecture/FrozenModelWrites/',
        // The rebuild guidelines point agents at the journal documents of the rebuild on purpose.
        '.ai/guidelines/rebuild-list.md',
        '.ai/guidelines/domain-development.md',
        '/testdata/',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'journal-references:1';
    }

    /**
     * @return non-empty-list<string>
     */
    public function fileNames(): array
    {
        return ['*.php', '*.sh', '*.ts', '*.vue', '*.js', '*.py', '*.css', '*Dockerfile', '*.conf', '*.md'];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return array_map(base_path(...), self::FOLDERS);
    }

    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        return JournalReferenceScan::in($path, $file->code);
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $judged = array_filter($facts, self::isJudged(...), ARRAY_FILTER_USE_KEY);

        return array_merge([], ...array_values($judged));
    }

    public function message(): string
    {
        return 'Say the reason in plain words instead of pointing at a journal record by number.';
    }

    private static function isJudged(string $path): bool
    {
        return ! array_any(self::NOT_JUDGED, fn (string $skipped) => str_contains($path, $skipped));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a comment naming a rule and a string naming an owner decision are pointed out and an example record is not', ['tests/Deprecated/Fixtures/JournalReferences/ReferringComment.php'], [])];
            }
        };
    }
}
