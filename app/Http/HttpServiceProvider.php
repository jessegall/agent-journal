<?php

declare(strict_types=1);

namespace App\Http;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\DomainRegistry;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Controllers\RenderPageController;
use App\Http\Live\RecordChangeBroadcaster;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/**
 * The app's HTTP machinery: `Route::page()` routes an address to the page object that draws it, every domain
 * event is broadcast to the live props of the open pages, and the domains' child pages are registered.
 */
final class HttpServiceProvider extends ServiceProvider
{
    /**
     * Binds the child page registry the domains fill while the journal boots.
     */
    public function register(): void
    {
        $this->app->singleton(ChildPageRegistry::class);
    }

    /**
     * Adds the page route to the router, and broadcasts every domain event's change of its groups.
     */
    public function boot(
        Router $router,
        Dispatcher $events,
        DomainRegistry $domains,
        ChildPageRegistry $childPages,
    ): void {
        $events->listen(BusMessage::class, RecordChangeBroadcaster::class);
        $this->registerChildPages($domains, $childPages);

        $router->macro('page', function (string $uri, string $page): Route {
            /**
             * @var Router $this
             */
            $route = $this->get($uri, RenderPageController::class);

            return $route->defaults(RenderPageController::PAGE, $page);
        });
    }

    /**
     * Adds the child pages every enabled domain registers to the child page registry.
     */
    private function registerChildPages(DomainRegistry $domains, ChildPageRegistry $childPages): void
    {
        foreach ($domains->domains() as $domain) {
            foreach ($domain->childPages() as $parent => $children) {
                foreach ($children as $child) {
                    $childPages->add($parent, $child);
                }
            }
        }
    }
}
