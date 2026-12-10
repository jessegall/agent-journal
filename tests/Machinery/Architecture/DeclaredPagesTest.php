<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Http\Navigation\DeclaredPageCatalogue;
use App\Support\Reflection\Reflector;
use Illuminate\Routing\Router;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageDeclarationScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every page is rendered by the controller of a page route; nothing else renders one.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class DeclaredPagesTest extends TestCase
{
    /**
     * How a page past the declarations is put right, shown with every finding.
     */
    private const string HOW_TO_FIX = 'Render the page from the controller of a page route in its owner\'s route file.';

    /**
     * The one render allowed beside the page routes' controllers: JournalController::renderPage, which every one calls.
     */
    private const array ALLOWED = [
        'app/Http/Controllers/JournalController.php render',
    ];

    public function test_a_render_is_caught(): void
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(PageDeclarationScan::class, [dirname(__DIR__).'/Fixtures/DeclaredPages']) as $path => $findings) {
            foreach ($findings as $finding) {
                $found[] = [basename($path).":{$finding['line']}", $finding['type']];
            }
        }

        sort($found);

        $this->assertSame([['FoundPage.php:16', 'render']], $found);
    }

    public function test_every_render_is_a_page_routes_controller(): void
    {
        $past = $this->pagesPastTheDeclarations();

        $this->assertSame([], $past, self::HOW_TO_FIX."\n".implode("\n", $past));
    }

    /**
     * Every finding outside its allowed place, as "path key", sorted with duplicates kept.
     *
     * @return list<string>
     */
    private function pagesPastTheDeclarations(): array
    {
        $entries = [];
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $allowed = [...self::ALLOWED, ...$this->pageRouteRenders()];

        foreach (ArchitectureTester::findingsInFolders(PageDeclarationScan::class, $folders) as $path => $findings) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($findings as $finding) {
                $entry = "{$relative} {$finding['type']}";

                if (! in_array($entry, $allowed, true)) {
                    $entries[] = $entry;
                }
            }
        }

        sort($entries);

        return $entries;
    }

    /**
     * The render of each page route's controller, as "path render": a controller renders its own page object.
     *
     * @return list<string>
     */
    private function pageRouteRenders(): array
    {
        $renders = [];

        foreach ($this->app->make(Router::class)->getRoutes()->getRoutes() as $route) {
            $controller = $route->getControllerClass();

            $isPage = array_key_exists(DeclaredPageCatalogue::PAGE_MARK, $route->defaults);

            if ($isPage && $controller !== null && Reflector::isExistingClass($controller)) {
                $file = Reflector::of($controller)->fileName()->get();
                $renders[] = substr($file, strlen(base_path()) + 1).' render';
            }
        }

        return $renders;
    }
}
