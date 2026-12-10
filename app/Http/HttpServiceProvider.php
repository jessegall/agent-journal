<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Controllers\RenderPageController;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/**
 * The app's HTTP machinery: `Route::page()` routes an address to the page object that draws it.
 */
final class HttpServiceProvider extends ServiceProvider
{
    /**
     * Adds the page route to the router: a GET route that renders the page object.
     */
    public function boot(Router $router): void
    {
        $router->macro('page', function (string $uri, string $page): Route {
            /**
             * @var Router $this
             */
            $route = $this->get($uri, RenderPageController::class);

            return $route->defaults(RenderPageController::PAGE, $page);
        });
    }
}
