<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Reflection\Contracts\ReflectorFactory;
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
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * Adds the routes of the pages among the screens, each behind the middleware all of them share.
     *
     * @param  list<class-string>  $screens
     * @param  list<string>  $sharedMiddleware
     * @return void
     */
    public function register(array $screens, array $sharedMiddleware): void
    {
        foreach ($screens as $screen) {
            if ($this->reflectors->make($screen)->isSubclassOf(PageObject::class)) {
                $this->addPage($screen, $sharedMiddleware);
            }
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
