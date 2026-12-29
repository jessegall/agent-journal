<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\JournalClass;
use App\Http\Controllers\OpenChildCardController;
use App\Http\Controllers\RenderPageController;
use App\Http\Pages\PageObject;
use App\Http\Support\SensitiveRoute;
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
     * Adds the addresses of the floating cards, each of which opens the page of the card with that card open.
     *
     * @param  ClassSelection<CardObject>  $cards
     * @return void
     */
    public function registerCards(ClassSelection $cards): void
    {
        foreach ($cards->names() as $card) {
            $route = $this->reader->routeOf($card);

            $this->router
                ->get($route->path, OpenChildCardController::class)
                ->defaults(OpenChildCardController::CARD, $card)
                ->middleware(['web', 'auth', ...$route->middleware])
                ->name($route->name);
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

        $added = $this->router
            ->get($route->path, RenderPageController::class)
            ->defaults(RenderPageController::PAGE, $page)
            ->middleware([...$sharedMiddleware, ...$route->middleware])
            ->name($route->name);

        if ($route->isSensitive) {
            $added->defaults(SensitiveRoute::DEFAULT, true);
        }
    }
}
