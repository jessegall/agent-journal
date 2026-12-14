<?php

declare(strict_types=1);

namespace App\Http;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\DomainRegistry;
use App\Http\Controllers\RenderPageController;
use App\Http\Live\RecordChangeBroadcaster;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\RecordCards\RecordCardRegistry;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Contracts\ChildScreenProvider;
use App\Http\TerminalMenus\Console\TerminalFileWriter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\View\Factory;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * The app's HTTP machinery: `Route::page()` routes an address to the page object that draws it, every domain
 * event is broadcast to the live props of the open pages, and the domains' child pages and cards are registered.
 */
final class HttpServiceProvider extends ServiceProvider
{
    /**
     * Binds the registries the domains fill while the journal boots.
     */
    #[Override]
    public function register(): void
    {
        $this->app->singleton(ChildScreenRegistry::class);
        $this->app->singleton(RecordCardRegistry::class);

        $this->registerConsoleCommands();
    }

    /**
     * Adds the page route to the router, and broadcasts every domain event's change of its groups.
     */
    public function boot(
        Router $router,
        Dispatcher $events,
        DomainRegistry $domains,
        ChildScreenRegistry $childScreens,
        RecordCardRegistry $cards,
        Factory $views,
    ): void {
        $views->addNamespace('wayfinder', resource_path('views/vendor/wayfinder'));

        $events->listen(BusMessage::class, RecordChangeBroadcaster::class);

        $this->registerChildScreens($domains, $childScreens);
        $this->registerCards($domains, $cards);

        $router->macro('page', function (string $uri, string $page): Route {
            /**
             * @var Router $this
             */
            $route = $this->get($uri, RenderPageController::class);

            return $route->defaults(RenderPageController::PAGE, $page);
        });

        $this->app->booted(fn () => $router->setRoutes($this->loadedRoutesOf($router, $domains)));
    }

    /**
     * Registers the artisan commands of the app's own pages and screens.
     */
    private function registerConsoleCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([TerminalFileWriter::class]);
        }
    }

    /**
     * Adds the child screens every enabled domain registers to the page each of them extends.
     */
    private function registerChildScreens(DomainRegistry $domains, ChildScreenRegistry $childScreens): void
    {
        $screens = $domains->classesOf(ChildScreenProvider::class, self::childScreensOf(...));

        foreach ($screens as $screen) {
            $childScreens->add($screen);
        }
    }

    /**
     * The domain's child screens.
     *
     * @param  ChildScreenProvider  $domain
     * @return list<class-string>
     */
    private static function childScreensOf(ChildScreenProvider $domain): array
    {
        return $domain->childScreens();
    }

    /**
     * The routes of the router without those of a page or a controller that needs a domain that is off.
     */
    private function loadedRoutesOf(Router $router, DomainRegistry $domains): RouteCollection
    {
        $loaded = new RouteCollection();

        foreach ($router->getRoutes()->getRoutes() as $route) {
            $class = $route->defaults[RenderPageController::PAGE] ?? $route->getControllerClass();

            $isLoaded = $class === null || $domains->loads($class);

            if ($isLoaded) {
                $loaded->add($route);
            }
        }

        return $loaded;
    }

    /**
     * Adds the card of every type of record the enabled domains have one for.
     */
    private function registerCards(DomainRegistry $domains, RecordCardRegistry $cards): void
    {
        foreach ($domains->providing(RecordCardProvider::class) as $domain) {
            foreach ($domain->recordCards() as $card) {
                $cards->add($card);
            }
        }
    }
}
