<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\RendererBinding;
use App\Support\ClientDeclarations;
use App\Support\Reflector;
use App\Web\Declarations\RegisteredPage;
use App\Web\Declarations\RegisteredSection;
use ReflectionClass;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Fixtures\NativeParts\UnregisteredPart;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every drawable component has a renderer and every page presentation has an owner.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class PageOwnersTest extends TestCase
{
    public function test_an_unregistered_concrete_component_is_reported_by_its_source(): void
    {
        $findings = $this->unregisteredComponents([dirname(__DIR__).'/Fixtures/NativeParts']);

        $this->assertSame(
            [dirname(__DIR__).'/Fixtures/NativeParts/UnregisteredPart.php' => UnregisteredPart::class],
            $findings,
        );
    }

    public function test_every_concrete_component_has_a_renderer_binding(): void
    {
        $this->assertNoResults($this->unregisteredComponents([app_path(), ...DomainFiles::domainCode()]));
    }

    public function test_an_orphan_page_file_is_caught_and_an_imported_child_and_a_registered_file_are_not(): void
    {
        $layout = new FrontendLayout(dirname(__DIR__).'/Fixtures/PageOwners', [], ['@/' => 'resources/js/']);

        $this->assertSame(
            ['resources/js/pages/sample/Orphan.vue is no registered page, section or native part, and no code imports it'],
            $layout->unownedPageFiles(['resources/js/pages/sample/Registered.vue']),
        );
    }

    public function test_every_page_file_is_registered_or_imported(): void
    {
        $unowned = FrontendLayout::ofProject(base_path())->unownedPageFiles($this->registeredFiles());

        $this->assertNoResults($unowned, implode("\n", $unowned));
    }

    /**
     * Each concrete component with no renderer binding, keyed by the file that declares it.
     *
     * @param  list<string>  $folders
     * @return array<string, class-string>
     */
    private function unregisteredComponents(array $folders): array
    {
        $declared = $this->app->make(ClientDeclarations::class)->renderers()->bindings;
        $missing = [];

        foreach (ScanCache::findingsInFolders(new ClassesDeclared(), $folders) as $file => $classes) {
            foreach ($classes as $class) {
                if (! Reflector::extendsType($class, Component::class) || Reflector::of($class)->isAbstract()) {
                    continue;
                }

                if (! isset($declared[$class])) {
                    $missing[$file] = $class;
                }
            }
        }

        return $missing;
    }

    /**
     * Every component file the declarations register, and each page a controller renders, as paths from the project
     * root.
     *
     * @return list<string>
     */
    private function registeredFiles(): array
    {
        $declarations = $this->app->make(ClientDeclarations::class);
        $files = [
            ...array_map(fn (RegisteredPage $page) => (string) $page->componentFile, $declarations->drawnPages()),
            ...array_filter(array_map(fn (RegisteredPage $page) => $page->windowFile, $declarations->pages())),
            ...array_map(fn (RegisteredSection $section) => $section->componentFile, $declarations->sections()),
            ...$this->controllerPageFiles(),
            ...array_map(fn (RendererBinding $binding) => $binding->file, $declarations->renderers()->bindings),
        ];

        return array_values(array_map(
            fn (string $file) => str_starts_with($file, '/') ? substr((string) realpath($file), strlen(base_path()) + 1) : $file,
            $files,
        ));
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
                if (! str_ends_with($class, 'Controller')) {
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
