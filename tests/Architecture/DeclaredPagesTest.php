<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\CorePages;
use App\Http\Components\Page\Page;
use App\Navigation\Declarations\DomainClient;
use App\Support\ClientDeclarations;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\PageDeclarationScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every page declares its layout in PHP: a page names no component of its own, and nothing
 * registers or renders a page past the declarations.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class DeclaredPagesTest extends TestCase
{
    /**
     * How a page past the declarations is put right, shown with every finding.
     */
    private const string HOW_TO_FIX = 'Register the page and its typed renderer with the owning domain.';

    /**
     * The one place each kind is allowed: the page builder makes the Page and its surfaces, the core pages the guest
     * surface, and the two controllers render.
     */
    private const array ALLOWED = [
        'app/Declarations/PageFields.php new-page',
        'app/Declarations/PageFields.php surface',
        'app/CorePages.php guest-surface',
        'app/Http/Controllers/Web/PageController.php render',
        'app/Http/Controllers/Web/LoginController.php render',
    ];

    public function test_a_component_a_missing_layout_a_split_chain_an_alias_a_new_page_a_surface_and_a_render_are_caught_and_the_guest_surface_told_apart(): void
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new PageDeclarationScan(), [dirname(__DIR__).'/Fixtures/DeclaredPages']) as $path => $findings) {
            foreach ($findings as $finding) {
                $found[] = basename($path).":{$finding['line']} {$finding['type']} {$finding['detail']}";
            }
        }

        sort($found);

        $this->assertSame(
            [
                'FoundPages.php:20 page split',
                'FoundPages.php:23 page orders',
                'FoundPages.php:24 page undeclared',
                'FoundPages.php:26 page aliased',
                'FoundPages.php:27 new-page ',
                'FoundPages.php:28 surface ',
                'FoundPages.php:29 render ',
                'LegalPages.php:31 guest-surface ',
            ],
            $found,
        );
    }

    public function test_every_page_is_declared(): void
    {
        $past = $this->pagesPastTheDeclarations();

        $this->assertSame([], $past, self::HOW_TO_FIX."\n".implode("\n", $past));
    }

    public function test_every_registered_page_is_drawn_by_the_shared_renderer(): void
    {
        $declarations = $this->app->make(ClientDeclarations::class);
        $renderers = $declarations->renderers()->bindings;

        foreach ($declarations->pages() as $page) {
            $this->assertSame(DomainClient::DECLARED_LAYOUT, $page->surface->component, $page->key);
            $this->assertTrue(is_subclass_of($page->surface->type, Page::class), $page->key);
            $this->assertArrayHasKey($page->surface->type, $renderers, $page->key);
        }

        $this->assertArrayHasKey(CorePages::login()->type, $renderers);
    }

    /**
     * Every finding outside its allowed place, as "path key", sorted with duplicates kept.
     *
     * @return list<string>
     */
    private function pagesPastTheDeclarations(): array
    {
        $entries = [];
        $folders = [app_path(), ...DomainFiles::domainCode()];

        foreach (ScanCache::findingsInFolders(new PageDeclarationScan(), $folders) as $path => $findings) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($findings as $finding) {
                $entry = "{$relative} ".($finding['type'] === 'page' ? $finding['detail'] : $finding['type']);
                $isGuestElsewhere = $finding['type'] === 'guest-surface' && ! in_array($entry, self::ALLOWED, true);

                if ($isGuestElsewhere) {
                    $entries[] = "{$relative} surface";
                } elseif (! in_array($entry, self::ALLOWED, true)) {
                    $entries[] = $entry;
                }
            }
        }

        sort($entries);

        return $entries;
    }
}
