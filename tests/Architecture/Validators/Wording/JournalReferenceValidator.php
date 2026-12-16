<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\JournalReferenceScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A comment, a string or a guideline says its reason in plain words: it never points at this project's own rules,
 * tasks, documents, plans, messages or owner decisions by number, which someone else opening the code does not have.
 * Each fault is "path:line"; the fixtures that hold samples are not judged.
 *
 * @extends CodeValidator<string>
 */
final readonly class JournalReferenceValidator extends CodeValidator
{
    /**
     * The folders.
     */
    private const array FOLDERS = [
        'app',
        'domain',
        'tests',
        'tools',
        'scripts',
        '.docker',
        'resources',
        'config',
        'database',
        '.ai/guidelines',
    ];

    /**
     * The not judged.
     */
    private const array NOT_JUDGED = [
        'tests/Fixtures/JournalReferences/',
        // The tool that removes journal references holds samples of them in its tests.
        'tools/refactoring/PHP/Tools/Edits/JournalReferenceRemover.php',
        'tests/Architecture/FrozenModelWrites/',
        '/testdata/',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'journal-references:2';
    }

    /**
     * @return non-empty-list<string>
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            '*.sh',
            '*.ts',
            '*.vue',
            '*.js',
            '*.py',
            '*.css',
            '*Dockerfile',
            '*.conf',
            '*.md',
        ];
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), self::FOLDERS);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        return JournalReferenceScan::in($path, $file->code);
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $judged = array_filter($facts, self::isJudged(...), ARRAY_FILTER_USE_KEY);

        return array_merge([], ...array_values($judged));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Say the reason in plain words instead of pointing at a journal record by number: the journal is not shipped with the project. Remove those in brackets of a Markdown file with php tools/refactor journal-references --apply.';
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isJudged(string $path): bool
    {
        return ! array_any(self::NOT_JUDGED, fn (string $skipped) => str_contains($path, $skipped));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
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
                    new FixtureCase('a comment naming a rule and a string naming an owner decision are pointed out and an example record is not', ['tests/Fixtures/JournalReferences/ReferringComment.php'], []),
                ];
            }
        };
    }
}
