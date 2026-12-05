<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Pages\ListPage\ListPage;
use App\Http\Pages\Setups\SetupStepPage;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\Architecture\Support\FrontendFiles;
use Tests\Fixtures\PageLayoutBase\Pages\BarePage;

/**
 * Pages of one kind extend one base page: a Vue page that draws a kind's layout is rendered by a page object that
 * extends the base page sending that layout's configuration.
 */
final class PageLayoutBaseTest extends TestCase
{
    /**
     * Each configured layout and the base page object that sends its configuration.
     *
     * @var array<string, class-string>
     */
    private const array BASE_OF_LAYOUT = [
        'ListPageLayout' => ListPage::class,
        'SetupStepLayout' => SetupStepPage::class,
    ];

    public function test_a_page_drawn_on_a_layout_without_its_base_page_is_found(): void
    {
        $root = dirname(__DIR__).'/Fixtures/PageLayoutBase';

        $this->assertSame(
            [
                'resources/js/pages/demo/Bare.vue: '.BarePage::class.' does not extend '.SetupStepPage::class,
                'resources/js/pages/demo/Unknown.vue: no page object renders demo/Unknown',
            ],
            $this->faults($root, [$root.'/Pages']),
        );
    }

    public function test_every_page_drawn_on_a_layout_extends_its_base_page(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertSame([], $this->faults($root, [$root.'/app']));
    }

    /**
     * @param  list<string>  $coreSources  the folders of the page objects of the core's pages
     * @return list<string>
     */
    private function faults(string $root, array $coreSources): array
    {
        $faults = [];

        foreach (new FrontendFiles($root)->paths(['vue']) as $path) {
            $relative = substr($path, strlen($root) + 1);
            $isPage = preg_match('~^(?:domain/(\w+)/)?resources/js/pages/(.+)\.vue$~', $relative, $location) === 1;

            if (! $isPage || str_contains($relative, '/partials/')) {
                continue;
            }

            $source = (string) file_get_contents($path);
            $sources = $location[1] === '' ? $coreSources : ["{$root}/domain/{$location[1]}/src"];

            foreach ($this->basesDrawn($source) as $base) {
                $faults[] = $this->faultOf($relative, $location[2], $base, $sources);
            }
        }

        sort($faults);

        return array_values(array_filter($faults));
    }

    /**
     * The base pages of the layouts a Vue page draws.
     *
     * @return list<class-string>
     */
    private function basesDrawn(string $source): array
    {
        $drawn = array_filter(
            self::BASE_OF_LAYOUT,
            fn (string $base, string $layout): bool => preg_match('~<'.$layout.'\b~', $source) === 1,
            ARRAY_FILTER_USE_BOTH,
        );

        return array_values($drawn);
    }

    /**
     * @param  class-string  $base
     * @param  list<string>  $sources
     */
    private function faultOf(string $path, string $component, string $base, array $sources): string|null
    {
        $page = $this->pageObjectOf($component, $sources);

        if ($page === null) {
            return "{$path}: no page object renders {$component}";
        }

        return is_subclass_of($page, $base) ? null : "{$path}: {$page} does not extend {$base}";
    }

    /**
     * The page object whose component is the given one, found by its COMPONENT constant or its component() answer.
     *
     * @param  list<string>  $sources
     * @return class-string|null
     */
    private function pageObjectOf(string $component, array $sources): string|null
    {
        $quoted = preg_quote("'{$component}'", '~');
        $rendersIt = '~(?:const string COMPONENT = |function component\(\): string\s*\{\s*return )'.$quoted.'~';

        foreach ($sources as $folder) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));

            foreach ($files as $file) {
                $source = $file instanceof SplFileInfo && $file->getExtension() === 'php'
                    ? (string) file_get_contents($file->getPathname())
                    : '';

                if (preg_match($rendersIt, $source) === 1) {
                    return $this->declaredClass($source);
                }
            }
        }

        return null;
    }

    /**
     * @return class-string|null
     */
    private function declaredClass(string $source): string|null
    {
        $hasNamespace = preg_match('~^namespace ([\w\\\\]+);~m', $source, $namespace) === 1;
        $hasClass = preg_match('~^(?:final |abstract |readonly )*class (\w+)~m', $source, $class) === 1;

        if (! $hasNamespace || ! $hasClass) {
            return null;
        }

        /** @var class-string $name */
        $name = $namespace[1].'\\'.$class[1];

        return $name;
    }
}
