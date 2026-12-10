<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\PageComponentFileScan;
use Tests\Architecture\TestCase;
use Tests\Architecture\Validators\Frontend\FrontendImportValidator;
use Tests\Deprecated\Support\Entries\PageConstantScan;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every page file is a page a controller renders, or a part some code imports.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class PageOwnersTest extends TestCase
{
    public function test_an_orphan_page_file_is_caught_and_an_imported_child_and_a_registered_file_are_not(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/PageOwners';
        $validator = new FrontendImportValidator($fixture, []);
        $found = $validator->validate(ArchitectureTester::findingsByFile($validator, [$fixture]));

        $actual = self::locationsOf(self::unownedPageFiles($found, ['resources/js/pages/sample/Registered.vue']));
        $this->assertSame(
            ['resources/js/pages/sample/Orphan.vue'],
            $actual,
        );
    }

    public function test_every_page_file_is_registered_or_imported(): void
    {
        $findings = ArchitectureTester::findingsOf(FrontendImportValidator::class);
        $unowned = self::unownedPageFiles($findings, $this->registeredFiles());

        $this->assertNoResults($unowned, implode("\n", $unowned));
    }

    /**
     * The page files no code imports and no controller or page object renders.
     *
     * @param  list<array{kind: string, file: string, text: string, domain: string}>  $findings
     * @param  list<string>  $registered  the registered component files, as paths from the project root
     * @return list<string>
     */
    private static function unownedPageFiles(array $findings, array $registered): array
    {
        $unimported = FrontendImportValidator::ofKind($findings, FrontendImportValidator::UNIMPORTED_PAGE);
        $unowned = array_filter($unimported, fn (array $finding) => ! in_array($finding['file'], $registered, true));

        return array_column(array_values($unowned), 'text');
    }

    /**
     * The file of each page a controller renders, as a path from the project root.
     *
     * @return list<string>
     */
    private function registeredFiles(): array
    {
        return array_map(
            fn (string $file) => str_starts_with($file, '/') ? substr((string) realpath($file), strlen(base_path()) + 1) : $file,
            [...$this->controllerPageFiles(), ...$this->pageObjectFiles()],
        );
    }

    /**
     * The file of each page a page object renders by its COMPONENT constant, and of each component it hands on to draw a
     * part of the page.
     *
     * @return list<string>
     */
    private function pageObjectFiles(): array
    {
        $finder = $this->app->make('inertia.view-finder');
        $folders = [app_path('Http/Pages'), app_path('Http/Layouts'), ...DomainFileReader::domainCode()];
        $files = [];

        foreach (ArchitectureTester::findingsInFolders(PageComponentFileScan::class, $folders) as $results) {
            foreach ($results as $result) {
                $files[] = $result['page'] === '' ? $result['component'] : $finder->entry($result['page']);
            }
        }

        return array_values(array_filter($files, is_file(...)));
    }

    /**
     * The file of each page a controller renders by its PAGE constant.
     *
     * @return list<string>
     */
    private function controllerPageFiles(): array
    {
        $finder = $this->app->make('inertia.view-finder');
        $files = [];

        $folders = [app_path('Http/Controllers'), ...DomainFileReader::domainCode()];

        foreach (ArchitectureTester::findingsInFolders(ClassesDeclared::class, $folders) as $classes) {
            foreach ($classes as $class) {
                if (! str_ends_with($class, 'Controller') || ! Reflector::isExistingClass($class)) {
                    continue;
                }

                foreach (PageConstantScan::pagesOf($class) as $page) {
                    $files[] = $finder->entry($page);
                }
            }
        }

        return $files;
    }
}
