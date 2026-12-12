<?php

declare(strict_types=1);

namespace App\Http;

use App\Engine\Bus\Contracts\BusMessage;
use App\Http\Controllers\RenderPageController;
use App\Http\Live\RecordChangeBroadcaster;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/**
 * The app's HTTP machinery: `Route::page()` routes an address to the page object that draws it, and every domain
 * event is broadcast to the live props of the open pages.
 */
final class HttpServiceProvider extends ServiceProvider
{
    /**
     * Adds the page route to the router, and broadcasts every domain event's change of its groups.
     */
    public function boot(Router $router, Dispatcher $events): void
    {
        $events->listen(BusMessage::class, RecordChangeBroadcaster::class);

        $router->macro('page', function (string $uri, string $page): Route {
            /**
             * @var Router $this
             */
            $route = $this->get($uri, RenderPageController::class);

            return $route->defaults(RenderPageController::PAGE, $page);
        });
    }
}
