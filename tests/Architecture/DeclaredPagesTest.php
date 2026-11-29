<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\ClientDeclarations;
use App\Web\Declarations\RegisteredPage;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\PageDeclarationScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every page declares its layout in PHP (rule 131, task 4277): a page names no component of its own, and nothing
 * registers or renders a page past the declarations. The pages not yet moved are listed, and the list only shrinks.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class DeclaredPagesTest extends TestCase
{
    /**
     * The pages that still name their own component, by file and key; the sign-in surface is listed as surface.
     */
    private const array NOT_YET_DECLARED = [
        'app/CorePages.php surface',
        'app/Pages/ConnectionsPages.php connect',
        'app/Pages/ConnectionsPages.php device',
        'app/Pages/ConnectionsPages.php file',
        'app/Pages/ConnectionsPages.php project',
        'app/Pages/ProcessPages.php run-outcome',
        'app/Pages/ProfilesPages.php account-start',
        'app/Pages/ScriptsPages.php profile-script',
        'app/Pages/SharingPages.php share-preview',
        'app/Pages/WebPages.php activity',
        'app/Pages/WebPages.php ask',
        'app/Pages/WebPages.php asks',
        'app/Pages/WebPages.php home',
        'app/Pages/WebPages.php terminal',
        'domain/Chat/src/ChatDomain.php conversation',
        'domain/Plans/src/PlansDomain.php phase',
    ];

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

    public function test_every_page_is_declared_but_the_listed_ones(): void
    {
        $this->assertSame(self::NOT_YET_DECLARED, $this->pagesPastTheDeclarations());
    }

    public function test_the_registered_pages_that_name_their_own_component_are_the_listed_ones(): void
    {
        $registered = array_map(
            fn (RegisteredPage $page) => $page->page->key,
            array_values(array_filter(
                $this->app->make(ClientDeclarations::class)->pages(),
                fn (RegisteredPage $page) => ! $page->page->isDeclared,
            )),
        );
        $listed = array_map(
            fn (string $entry) => substr($entry, strrpos($entry, ' ') + 1),
            array_values(array_filter(self::NOT_YET_DECLARED, fn (string $entry) => ! str_ends_with($entry, ' surface'))),
        );
        sort($registered);
        sort($listed);

        $this->assertSame($listed, $registered);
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
