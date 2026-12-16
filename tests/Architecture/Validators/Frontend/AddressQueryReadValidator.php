<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each place frontend code reads or writes a value of the address's query: a selection such as ?project= or ?tab= is
 * the page's own route path, and only a list's search words, filter and page number stay query values, which the list
 * query modules own. Tests and the generated routes are left out. Each fault is "line<TAB>text of the line".
 *
 * @extends CodeValidator<string>
 */
final readonly class AddressQueryReadValidator extends CodeValidator
{
    /**
     * The query access.
     */
    private const string QUERY_ACCESS = '/\bsearchParams\b|\bURLSearchParams\b/';

    /**
     * The files that own a list's query values: its search words, filter and page number.
     */
    private const array LIST_QUERY_OWNERS = [
        'resources/js/composables/useListQuery.ts',
        'resources/js/components/list/ListPager.vue',
    ];

    /**
     * The folders of generated routes.
     */
    private const array GENERATED = [
        'resources/js/wayfinder/',
        'resources/js/routes/',
        'resources/js/actions/',
        'resources/js/generated/',
    ];

    // ----------[ Rule ]----------

    /**
     * @param  string|null  $root  the folder the files' paths start from, the project when none
     */
    public function __construct(private string|null $root = null) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'address-query-reads:2:'.hash('sha1', $this->rootFolder());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.js',
            '*.ts',
            '*.vue',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        $root = $this->rootFolder();

        return [
            $root.'/resources/js',
            ...self::pathsMatching($root.'/domain/*/resources/js'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen($this->rootFolder()) + 1);

        if (! self::isJudged($path)) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            if (self::regexMatch(self::QUERY_ACCESS, $line) === 1) {
                $faults[] = ($index + 1)."\t".trim($line);
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give the selection its own route path and visit it with a generated route:';
    }

    /**
     * The faults of each file as one sorted `path:line` list, paths from the root.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $locations = [];

        foreach ($facts as $absolute => $faults) {
            $path = substr($absolute, strlen($this->rootFolder()) + 1);

            foreach ($faults as $fault) {
                $locations[] = $path.':'.explode("\t", $fault)[0];
            }
        }

        sort($locations);

        return $locations;
    }

    /**
     * @return string
     */
    private function rootFolder(): string
    {
        return $this->root ?? base_path();
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isJudged(string $path): bool
    {
        $isTest = str_contains($path, '.test.');
        $isGenerated = array_any(self::GENERATED, fn (string $folder) => str_starts_with($path, $folder));

        return ! $isTest && ! $isGenerated && ! in_array($path, self::LIST_QUERY_OWNERS, true);
    }

    // ----------[ Tests ]----------

    /**
     * A page never decides what it shows from a query value: a chosen project, tab or record is its own route path, and
     * only the list query modules read or write the query, for a list's search words, filter and page number.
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
                    new FixtureCase('query reads are found outside the list query module', ['tests/Fixtures/AddressQueryReads'], [
                        'domain/Notes/resources/js/NoteTab.vue:3',
                        'resources/js/composables/useSelectedNote.ts:3',
                    ], configuredValidator: new AddressQueryReadValidator(base_path('tests/Fixtures/AddressQueryReads'))),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Give the selection its own route path and visit it with a generated route:';

            public function test_no_frontend_code_reads_a_selection_from_the_address_query(): void
            {
                $this->assertNoResults(CodeValidatorRegistry::findingsOf(AddressQueryReadValidator::class), self::HOW_TO_FIX);
            }

            public function test_query_reads_are_found_outside_the_list_query_module(): void
            {
                $this->assertSame(
                    [
                        'domain/Notes/resources/js/NoteTab.vue:3',
                        'resources/js/composables/useSelectedNote.ts:3',
                    ],
                    self::fixtureFindings(),
                );
            }

            /**
             * The `path:line` of each query read in the frontend of the fixture folder.
             *
             * @return list<string>
             */
            private static function fixtureFindings(): array
            {
                $validator = new AddressQueryReadValidator(base_path('tests/Fixtures/AddressQueryReads'));

                return $validator->validate(CodeValidatorRegistry::findingsByFile($validator, $validator->paths()));
            }
        };
    }
}
