<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\JournalClass;
use App\Http\Controllers\RenderPageController;
use App\Http\Pages\PageObject;
use Illuminate\Routing\Router;

/**
 * Gives every listed page its route. Screens a controller answers, such as those of the terminal, are passed by.
 */
final readonly class PageRouteRegistrar
{
    public function __construct(
        private Router $router,
        private PageRouteReader $reader,
    ) {}

    /**
     * Adds the routes of the pages: a page of a domain is always behind a sign-in, one of the journal itself names its own
     * middleware.
     *
     * @param  ClassSelection<PageObject>  $pages
     * @return void
     */
    public function register(ClassSelection $pages): void
    {
        foreach ($pages->all() as $page) {
            $sharedMiddleware = $page->owner === JournalClass::ENGINE ? ['web'] : ['web', 'auth'];

            $this->addPage($page->name, $sharedMiddleware);
        }
    }

    /**
     * Adds the route that renders the page.
     *
     * @param  class-string  $page
     * @param  list<string>  $sharedMiddleware
     * @return void
     */
    private function addPage(string $page, array $sharedMiddleware): void
    {
        $route = $this->reader->routeOf($page);

        $this->router
            ->get($route->path, RenderPageController::class)
            ->defaults(RenderPageController::PAGE, $page)
            ->middleware([...$sharedMiddleware, ...$route->middleware])
            ->name($route->name);
    }
}
