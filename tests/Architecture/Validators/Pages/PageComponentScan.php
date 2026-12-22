<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The components a file names by a literal path: through relativeComponent('...'), owned by the file's own domain or
 * core, or through new PageComponentData(owner, '...'), with the owner written out ('' for core).
 *
 * @extends CodeValidator<array{owner: string|null, path: string}>
 */
final readonly class PageComponentScan extends CodeValidator
{
    /**
     * The relative.
     */
    private const string RELATIVE = '/relativeComponent\(\s*\'([^\']+)\'\s*\)/';

    /**
     * The written.
     */
    private const string WRITTEN = '/new PageComponentData\(\s*(null|\'[^\']*\')\s*,\s*\'([^\']+)\'\s*\)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-components-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll(self::RELATIVE, $file->code, $relative);
        self::regexMatchAll(self::WRITTEN, $file->code, $written, PREG_SET_ORDER);

        $byNamedDomain = array_map(self::ownedByTheFile(...), $relative[1]);
        $byWrittenOwner = array_map(self::ownedAsWritten(...), $written);

        return array_values([...$byNamedDomain, ...$byWrittenOwner]);
    }

    /**
     * @param  string  $path
     * @return array{owner: null, path: string}
     */
    private static function ownedByTheFile(string $path): array
    {
        return [
            'owner' => null,
            'path' => $path,
        ];
    }

    /**
     * @param  array<int, string>  $match
     * @return array{owner: string, path: string}
     */
    private static function ownedAsWritten(array $match): array
    {
        $owner = $match[1] === 'null' ? '' : trim($match[1], "'");

        return [
            'owner' => $owner,
            'path' => $match[2],
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Every component a page names by a literal path exists under its owner's resources/js folder: core's, or the folder
     * of the domain it names, in that domain's exact case, so a misspelt owner fails here, not when the page opens.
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
                    new FixtureCase('a misspelt owner and a missing file are reported', ['tests/Fixtures/PageComponents'], [
                        [
                            'owner' => null,
                            'path' => 'pages/MissingReader',
                        ],
                        [
                            'owner' => 'Notes',
                            'path' => 'pages/NoteReader',
                        ],
                        [
                            'owner' => 'notes',
                            'path' => 'pages/NoteReader',
                        ],
                    ]),
                ];
            }

            /**
             * The note page.
             */
            private const string NOTE_PAGE = 'domain/Notes/src/NotePage.php';

            /**
             * The between.
             */
            private const string BETWEEN = ': ';

            public function test_every_named_page_component_exists(): void
            {
                $this->assertNoResults($this->missingUnder(base_path()));
            }

            public function test_a_misspelt_owner_and_a_missing_file_are_reported(): void
            {
                $missing = $this->missingUnder(base_path('tests/Fixtures/PageComponents'));

                $this->assertSame([
                    self::NOTE_PAGE.self::BETWEEN.'domain/Notes/resources/js/pages/MissingReader.vue',
                    self::NOTE_PAGE.self::BETWEEN.'domain/notes/resources/js/pages/NoteReader.vue',
                ], $missing);
            }

            /**
             * Each named component under the root whose file is not there, as "naming file: component file".
             *
             * @param  string  $root
             * @return list<string>
             */
            private function missingUnder(string $root): array
            {
                $domainFolders = DomainFileReader::foldersMatching("{$root}/domain/*");
                $domains = array_map(static fn (string $folder): string => DomainFileReader::domainFolderOf(substr($folder, strlen($root) + 1)), $domainFolders);

                $candidates = [$root.'/app', ...DomainFileReader::foldersMatching("{$root}/domain/*/src")];

                $folders = array_values(array_filter($candidates, is_dir(...)));
                $missing = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    PageComponentScan::class,
                    $folders,
                ) as $path => $components) {
                    $relative = substr($path, strlen($root) + 1);

                    foreach ($components as $component) {
                        $domain = $component['owner'] ?? $this->domainOf($relative);
                        $file = $this->fileOf($domain, $component['path']);
                        $isKnownOwner = $domain === '' || in_array($domain, $domains, true);

                        if (! $isKnownOwner || ! is_file("{$root}/{$file}")) {
                            $missing[] = "{$relative}: {$file}";
                        }
                    }
                }

                sort($missing);

                return $missing;
            }

            /**
             * The component's file under the domain's resources/js folder, or core's for an empty domain.
             */
            private function fileOf(string $domain, string $path): string
            {
                if ($domain === '') {
                    return "resources/js/{$path}.vue";
                }

                return "domain/{$domain}/resources/js/{$path}.vue";
            }

            /**
             * @param  string  $namingFile
             * @return string
             */
            private function domainOf(string $namingFile): string
            {
                return DomainFileReader::domainFolderOf($namingFile);
            }
        };
    }
}
