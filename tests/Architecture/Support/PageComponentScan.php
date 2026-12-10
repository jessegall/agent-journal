<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The components a file names by a literal path: through relativeComponent('...'), owned by the file's own domain or
 * core, or through new PageComponentData(owner, '...'), with the owner written out ('' for core).
 *
 * @extends ArchitectureValidator<array{owner: string|null, path: string}>
 */
final readonly class PageComponentScan extends ArchitectureValidator
{
    private const string RELATIVE = '/relativeComponent\(\s*\'([^\']+)\'\s*\)/';

    private const string WRITTEN = '/new PageComponentData\(\s*(null|\'[^\']*\')\s*,\s*\'([^\']+)\'\s*\)/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'page-components-1';
    }

    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll(self::RELATIVE, $file->code, $relative);
        self::regexMatchAll(self::WRITTEN, $file->code, $written, PREG_SET_ORDER);

        $byNamedDomain = array_map(self::ownedByTheFile(...), $relative[1]);
        $byWrittenOwner = array_map(self::ownedAsWritten(...), $written);

        return array_values([...$byNamedDomain, ...$byWrittenOwner]);
    }

    /**
     * @return array{owner: null, path: string}
     */
    private static function ownedByTheFile(string $path): array
    {
        return ['owner' => null, 'path' => $path];
    }

    /**
     * @param  array<int, string>  $match
     * @return array{owner: string, path: string}
     */
    private static function ownedAsWritten(array $match): array
    {
        $owner = $match[1] === 'null' ? '' : trim($match[1], "'");

        return ['owner' => $owner, 'path' => $match[2]];
    }

    // ----------[ Tests ]----------

    /**
     * Every component a page names by a literal path exists under its owner's resources/js folder: core's, or the folder
     * of the domain it names, in that domain's exact case, so a misspelt owner fails here, not when the page opens.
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
                return [new FixtureCase('a misspelt owner and a missing file are reported', ['tests/Deprecated/Fixtures/PageComponents'], [['owner' => null, 'path' => 'pages/MissingReader'], ['owner' => 'Notes', 'path' => 'pages/NoteReader'], ['owner' => 'notes', 'path' => 'pages/NoteReader']])];
            }

            private const string NOTE_PAGE = 'domain/Notes/src/NotePage.php';

            private const string BETWEEN = ': ';

            public function test_every_named_page_component_exists(): void
            {
                $this->assertNoResults($this->missingUnder(base_path()));
            }

            public function test_a_misspelt_owner_and_a_missing_file_are_reported(): void
            {
                $missing = $this->missingUnder(base_path('tests/Deprecated/Fixtures/PageComponents'));

                $this->assertSame([
                    self::NOTE_PAGE.self::BETWEEN.'domain/Notes/resources/js/pages/MissingReader.vue',
                    self::NOTE_PAGE.self::BETWEEN.'domain/notes/resources/js/pages/NoteReader.vue',
                ], $missing);
            }

            /**
             * Each named component under the root whose file is not there, as "naming file: component file".
             *
             * @return list<string>
             */
            private function missingUnder(string $root): array
            {
                $domains = array_map(basename(...), DomainFileReader::foldersMatching("{$root}/domain/*"));
                $candidates = [$root.'/app', ...DomainFileReader::foldersMatching("{$root}/domain/*/src")];
                $folders = array_values(array_filter($candidates, is_dir(...)));
                $missing = [];

                foreach (ArchitectureTester::findingsInFolders(PageComponentScan::class, $folders) as $path => $components) {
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

            private function domainOf(string $namingFile): string
            {
                $pieces = explode('/', $namingFile);

                if ($pieces[0] !== 'domain') {
                    return '';
                }

                return $pieces[1];
            }
        };
    }
}
