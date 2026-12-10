<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageComponentScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every component a page names by a literal path exists under its owner's resources/js folder: core's, or the folder
 * of the domain it names, in that domain's exact case, so a misspelt owner fails here, not when the page opens.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every PHP file of app and the domains.')]
final class PageComponentsExistTest extends TestCase
{
    private const string NOTE_PAGE = 'domain/Notes/src/NotePage.php';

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
}
