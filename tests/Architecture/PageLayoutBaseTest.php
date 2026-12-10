<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PageLayoutBaseValidator;
use Tests\Fixtures\PageLayoutBase\Pages\BarePage;

/**
 * Pages of one kind extend one base page: a Vue page that draws a kind's layout is rendered by a page object that
 * extends the base page sending that layout's configuration.
 */
final class PageLayoutBaseTest extends TestCase
{
    public function test_a_page_drawn_on_a_layout_without_its_base_page_is_found(): void
    {
        $root = dirname(__DIR__).'/Fixtures/PageLayoutBase';

        $expected = [
            $this->unextendedFault('resources/js/pages/demo/Bare.vue', BarePage::class, SetupStepPageLayout::class),
            $this->unrenderedFault('resources/js/pages/demo/Unknown.vue', 'demo/Unknown'),
        ];
        $actual = $this->fixtureFaults($root, [$root.'/Pages'], [$root.'/resources', $root.'/Pages']);
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_every_page_drawn_on_a_layout_extends_its_base_page(): void
    {
        $this->assertSame([], ArchitectureTester::findingsOf(PageLayoutBaseValidator::class));
    }

    /**
     * @param  list<string>  $coreSources  the folders of the page objects of the core's pages
     * @param  list<string>  $paths  the folders of the pages and of the page objects
     * @return list<string>
     */
    private function fixtureFaults(string $root, array $coreSources, array $paths): array
    {
        $validator = new PageLayoutBaseValidator($root, $coreSources);

        return $validator->validate(ArchitectureTester::findingsByFile($validator, $paths));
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
