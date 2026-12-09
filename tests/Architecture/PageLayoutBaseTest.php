<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Layouts\Setups\SetupPageLayout;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Support\Reflection\Reflector;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\DeclaredClassScan;
use Tests\Architecture\Support\FrontendFileList;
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
        'ListPageLayout' => ListPageLayout::class,
        'SetupStepPageLayout' => SetupStepPageLayout::class,
        'SetupPageLayout' => SetupPageLayout::class,
    ];

    public function test_a_page_drawn_on_a_layout_without_its_base_page_is_found(): void
    {
        $root = dirname(__DIR__).'/Fixtures/PageLayoutBase';

        $this->assertSame(
            [
                $this->unextendedFault('resources/js/pages/demo/Bare.vue', BarePage::class, SetupStepPageLayout::class),
                $this->unrenderedFault('resources/js/pages/demo/Unknown.vue', 'demo/Unknown'),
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

        foreach (new FrontendFileList($root)->paths(['vue']) as $path) {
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
            return $this->unrenderedFault($path, $component);
        }

        return Reflector::extendsType($page, $base) ? null : $this->unextendedFault($path, $page, $base);
    }

    /**
     * The page object whose component is the given one, found by its COMPONENT constant or its component() answer.
     *
     * @param  list<string>  $sources
     */
    private function pageObjectOf(string $component, array $sources): string|null
    {
        $quoted = preg_quote("'{$component}'", '~');
        $rendersIt = '~(?:const string COMPONENT = |function component\(\): string\s*\{\s*return )'.$quoted.'~';

        foreach (DeclaredClassScan::in($sources) as $class => $source) {
            if (preg_match($rendersIt, $source) === 1) {
                return $class;
            }
        }

        return null;
    }

    private function unrenderedFault(string $path, string $component): string
    {
        return "{$path}: no page object renders {$component}";
    }

    private function unextendedFault(string $path, string $page, string $base): string
    {
        return "{$path}: {$page} does not extend {$base}";
    }
}
