<?php

declare(strict_types=1);

namespace App\Http;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\MessagesSent;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Reflection\Reflector;
use App\Http\Controllers\RenderPageController;
use App\Http\Live\LiveGroupCollector;
use App\Http\Live\RecordChangeBroadcaster;
use App\Http\Pages\Contracts\RecordCard;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\RecordCards\RecordCardRegistry;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Contracts\ChildScreen;
use App\Http\Screens\Contracts\ScreenProvider;
use App\Http\Screens\Contracts\SharedTab;
use App\Http\Screens\CoreScreenProvider;
use App\Http\Screens\PageRouteRegistrar;
use App\Http\Support\AgentFilesDeletionReader;
use App\Http\Support\Contracts;
use App\Http\TerminalMenus\Console\TerminalFileWriter;
use App\Mcp;
use App\Mcp\JournalServer;
use App\Mcp\ToolIndex;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * The app's HTTP machinery: every listed page gets the route it declares, every domain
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

        $this->app->scoped(LiveGroupCollector::class);

        $this->app->singleton(ToolIndex::class, self::toolIndexOf(...));

        $this->app->bind(Mcp\Contracts\ToolIndex::class, ToolIndex::class);

        $this->app->bind(Contracts\AgentFilesDeletionReader::class, AgentFilesDeletionReader::class);
        $this->app->bind(RecordCards\Contracts\RecordCardReader::class, RecordCards\RecordCardReader::class);

        $this->registerConsoleCommands();
    }

    /**
     * The index of the journal's tools: the engine's own and those of every enabled domain.
     */
    private static function toolIndexOf(Application $app): ToolIndex
    {
        $domains = $app->make(DomainRegistry::class);

        return new ToolIndex(JournalServer::ENGINE_TOOLS, $domains, $app);
    }

    /**
     * Registers the screens and their routes, behind those of the controllers, and broadcasts every domain event's change of its groups.
     */
    public function boot(
        Router $router,
        Dispatcher $events,
        DomainRegistry $domains,
        ChildScreenRegistry $childScreens,
        RecordCardRegistry $cards,
        PageRouteRegistrar $pages,
        Factory $views,
    ): void {
        $views->addNamespace('wayfinder', resource_path('views/vendor/wayfinder'));

        $events->listen(BusMessage::class, RecordChangeBroadcaster::class);
        $events->listen(MessagesSent::class, [RecordChangeBroadcaster::class, 'broadcast']);

        $this->registerScreens($domains, $childScreens);
        $this->registerCards($domains, $cards);

        $this->app->booted(fn () => $this->registerRoutes($router, $domains, $pages));
    }

    /**
     * Adds the routes of every page to those of the controllers, and leaves out those that need a domain that is off.
     */
    private function registerRoutes(Router $router, DomainRegistry $domains, PageRouteRegistrar $pages): void
    {
        $pages->register(new CoreScreenProvider()->screens(), ['web']);
        $pages->register($domains->classesOf(ScreenProvider::class, self::screensOf(...)), ['web', 'auth']);

        $router->setRoutes($this->loadedRoutesOf($router, $domains));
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
     * Adds the child screens among the screens of every enabled domain to the page each of them extends.
     */
    private function registerScreens(DomainRegistry $domains, ChildScreenRegistry $childScreens): void
    {
        $screens = $domains->classesOf(ScreenProvider::class, self::screensOf(...));

        foreach ($screens as $screen) {
            $reflector = Reflector::of($screen);
            $hasTab = $reflector->implements(ChildScreen::class) && ! $reflector->implements(SharedTab::class);

            if ($hasTab) {
                $childScreens->add($screen);
            }
        }
    }

    /**
     * The domain's screens.
     *
     * @param  ScreenProvider  $domain
     * @return list<class-string>
     */
    private static function screensOf(ScreenProvider $domain): array
    {
        return $domain->screens();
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
        foreach ($domains->classesOf(RecordCardProvider::class, self::cardsOf(...)) as $card) {
            $cards->add($card);
        }
    }

    /**
     * The record cards the domain has.
     *
     * @param  RecordCardProvider  $domain
     * @return list<class-string<RecordCard>>
     */
    private static function cardsOf(RecordCardProvider $domain): array
    {
        return $domain->recordCards();
    }
}
