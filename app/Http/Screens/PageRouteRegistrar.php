<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Authorization\Policy;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\JournalClass;
use App\Engine\Reflection\Reflector;
use App\Http\Controllers\OpenChildCardController;
use App\Http\Controllers\RenderPageController;
use App\Http\Controllers\ShowExampleController;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Examples\ExampleAddress;
use App\Http\Examples\Exceptions\ExampleUnfit;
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
     * Adds the address of the example of each page that has one, behind the sign-in and the middleware of the page.
     *
     * @param  ClassSelection<PageExample>  $examples
     * @return void
     */
    public function registerExamples(ClassSelection $examples): void
    {
        foreach ($examples->all() as $example) {
            $page = $example->attribute(ExampleOf::class)->page;
            $route = $this->reader->routeOf($page);

            if (str_contains($route->path, '{') || Reflector::of($page)->hasAttribute(Policy::class)) {
                throw ExampleUnfit::ofPage($example->name, $page);
            }

            $this->router
                ->get(ExampleAddress::pathOf($route->path), ShowExampleController::class)
                ->defaults(ShowExampleController::EXAMPLE, $example->name)
                ->defaults(ShowExampleController::PAGE, $page)
                ->middleware(['web', 'auth', ...$route->middleware])
                ->name(ExampleAddress::nameOf($route->path));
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
            ->where($route->patterns)
            ->name($route->name);

        if ($route->isSensitive) {
            $added->defaults(SensitiveRoute::DEFAULT, true);
        }
    }
}
