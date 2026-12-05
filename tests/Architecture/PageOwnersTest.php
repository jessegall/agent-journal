<?php

declare(strict_types=1);

namespace Tests\Architecture;

use ReflectionClass;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Architecture\Support\PageComponentFiles;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every page file is a page a controller renders, or a part some code imports.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class PageOwnersTest extends TestCase
{
    public function test_an_orphan_page_file_is_caught_and_an_imported_child_and_a_registered_file_are_not(): void
    {
        $layout = new FrontendLayout(dirname(__DIR__).'/Fixtures/PageOwners', [], ['@/' => 'resources/js/']);

        $this->assertSame(
            ['resources/js/pages/sample/Orphan.vue is no page a controller renders, and no code imports it'],
            $layout->unownedPageFiles(['resources/js/pages/sample/Registered.vue']),
        );
    }

    public function test_every_page_file_is_registered_or_imported(): void
    {
        $unowned = FrontendLayout::ofProject(base_path())->unownedPageFiles($this->registeredFiles());

        $this->assertNoResults($unowned, implode("\n", $unowned));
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
        $folders = [app_path('Http/Pages'), ...DomainFiles::domainCode()];
        $files = [];

        foreach (ScanCache::findingsInFolders(new PageComponentFiles(), $folders) as $results) {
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

        $folders = [app_path('Http/Controllers'), ...DomainFiles::domainCode()];

        foreach (ScanCache::findingsInFolders(new ClassesDeclared(), $folders) as $classes) {
            foreach ($classes as $class) {
                if (! str_ends_with($class, 'Controller') || ! class_exists($class)) {
                    continue;
                }

                // A controller names each page it renders in a constant, PAGE or one ending in _PAGE.
                foreach (new ReflectionClass($class)->getReflectionConstants() as $constant) {
                    if ($constant->getName() === 'PAGE' || str_ends_with($constant->getName(), '_PAGE')) {
                        $files[] = $finder->entry((string) $constant->getValue());
                    }
                }
            }
        }

        return $files;
    }
}
