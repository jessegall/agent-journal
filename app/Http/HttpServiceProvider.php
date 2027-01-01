<?php

declare(strict_types=1);

namespace App\Http;

use App\Authorization\Policy;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\MessagesSent;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\Drivers;
use App\Engine\Health\Events\AgentActivityRecorded;
use App\Engine\Health\Events\HealthEvent;
use App\Engine\Health\Events\HealthMeasured;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\PageCommandRunner;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Console\GenerateRoutes;
use App\Http\Console\UpdateLogReporter;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Live\AgentActivityBroadcaster;
use App\Http\Live\HealthSummaryBroadcaster;
use App\Http\Live\LiveGroupCollector;
use App\Http\Live\ProcessBroadcaster;
use App\Http\Live\RaisedGroupCollector;
use App\Http\Live\RecordChangeBroadcaster;
use App\Http\Middleware\AuthorizeRequest;
use App\Http\Middleware\RequirePassword;
use App\Http\Middleware\ShareEndpointRequest;
use App\Http\Octane\WorkerRestarter;
use App\Http\Pages\PageObject;
use App\Http\Passwords\PasswordMarks;
use App\Http\Screens\CardObject;
use App\Http\Screens\ChildCardRegistry;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Console\ExtensionBootCheck;
use App\Http\Screens\Console\ExtensionPageOpener;
use App\Http\Screens\PageRouteRegistrar;
use App\Http\Support\AgentFilesDeletionReader;
use App\Http\Support\Contracts;
use App\Http\Support\RouteClass;
use App\Http\TerminalMenus\Console\TerminalFileWriter;
use App\Mcp\ListedToolRegistry;
use App\Mcp\ToolIndex;
use App\Mcp\ToolSnapshotRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\View\Factory;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Support\Arr;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Octane\FrankenPhp\ServerProcessInspector;
use Laravel\Wayfinder\GenerateCommand;
use Override;

/**
 * The app's HTTP machinery: every listed page gets the route it declares, every domain
 * event is broadcast to the live props of the open pages, and the domains' child pages are registered.
 */
final class HttpServiceProvider extends ServiceProvider
{
    /**
     * The class that fills each contract of the pages.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        Actions\Contracts\PageCommandRunner::class => PageCommandRunner::class,
        Instructions\Contracts\InstructionPreviewReader::class => Instructions\InstructionPreviewReader::class,
        Menus\Contracts\ContextMenuRegistry::class => Menus\ContextMenuRegistry::class,
        Publishing\Contracts\PublicationReviewReader::class => Publishing\PublicationReviewReader::class,
        Responses\Contracts\PageActionResponder::class => Responses\PageActionResponder::class,
        Screens\Contracts\ChildCardRegistry::class => ChildCardRegistry::class,
        Screens\Contracts\ChildScreenRegistry::class => ChildScreenRegistry::class,
    ];

    /**
     * Binds what the pages and the tools read from the domains.
     */
    #[Override]
    public function register(): void
    {
        // Fortify's own addresses change and show the two-step secret without the password; the journal has its own.
        Fortify::ignoreRoutes();

        $this->app->scoped(LiveGroupCollector::class);
        $this->app->scoped(RaisedGroupCollector::class);

        $this->app->singleton(ToolIndex::class);

        $this->app->bind(Drivers\Contracts\ToolIndex::class, ToolIndex::class);
        $this->app->bind(ServerProcessInspector::class, WorkerRestarter::class);

        $this->app->singleton(ToolSnapshotRegistry::class);
        $this->app->singleton(ListedToolRegistry::class);

        $this->app->bind(Contracts\AgentFilesDeletionReader::class, AgentFilesDeletionReader::class);

        $this->registerConsoleCommands();
    }

    /**
     * Registers the routes of the pages, behind those of the controllers, and broadcasts every domain event's change of its groups.
     */
    public function boot(
        Router $router,
        Dispatcher $events,
        DomainRegistry $domains,
        Journal $journal,
        PageRouteRegistrar $pages,
        Factory $views,
    ): void {
        $views->addNamespace('wayfinder', resource_path('views/vendor/wayfinder'));

        $broadcast = RequestContainerListener::for(RecordChangeBroadcaster::class, 'broadcast');
        $showHealth = RequestContainerListener::for(HealthSummaryBroadcaster::class);

        $events->listen(BusMessage::class, RequestContainerListener::for(RecordChangeBroadcaster::class));
        $events->listen(MessagesSent::class, $broadcast);
        $events->listen([HealthEvent::class, HealthMeasured::class], $showHealth);
        $events->listen(AgentActivityRecorded::class, RequestContainerListener::for(AgentActivityBroadcaster::class));

        $this->callAfterResolving(Schedule::class, self::scheduleBroadcasts(...));

        $this->app->booted(fn () => $this->registerRoutes($router, $domains, $journal, $pages));
    }

    /**
     * Adds the routes of every page to those of the controllers, and leaves out those that need a domain that is off.
     */
    private function registerRoutes(
        Router $router,
        DomainRegistry $domains,
        Journal $journal,
        PageRouteRegistrar $pages,
    ): void {
        $pages->register($journal->pages()->implementing(PageObject::class));
        $pages->registerCards($journal->pages()->implementing(CardObject::class));
        $pages->registerExamples($journal->extensions()->implementing(PageExample::class));

        $router->setRoutes($this->loadedRoutesOf($router, $domains));
    }

    /**
     * Schedules what the pages get by the clock.
     */
    private static function scheduleBroadcasts(Schedule $schedule): void
    {
        $schedule->call(ProcessBroadcaster::class)->everyTwoSeconds()->name('show-followed-processes');
    }

    /**
     * Registers the artisan commands of the app's own pages and screens.
     */
    private function registerConsoleCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->app->bind(GenerateCommand::class, GenerateRoutes::class);

            $this->commands([
                ExtensionBootCheck::class,
                ExtensionPageOpener::class,
                TerminalFileWriter::class,
                UpdateLogReporter::class,
            ]);
        }
    }

    /**
     * Has the route ask for the password behind all its other middleware, so what refuses the request does so first.
     */
    private function putPasswordLast(Route $route): void
    {
        [$asking, $others] = Arr::partition($route->middleware(), RequirePassword::is(...));

        $route->setAction([
            ...$route->getAction(),
            'middleware' => [...$others, array_first($asking) ?? RequirePassword::class],
        ]);
    }

    /**
     * The routes of the router without those of a page or a controller that needs a domain that is off. One that names a
     * policy passes it first, and one that needs the password asks for it last. The address that runs a command by its
     * name stands behind every address of its own.
     */
    private function loadedRoutesOf(Router $router, DomainRegistry $domains): RouteCollection
    {
        $passwords = $this->app->make(PasswordMarks::class);
        $loaded = new RouteCollection();
        $byName = [];

        foreach ($router->getRoutes()->getRoutes() as $route) {
            $class = RouteClass::of($route);
            $isLoaded = $class->map($domains->loads(...))->getOrElse(true);

            if (! $isLoaded) {
                continue;
            }

            $isGuarded = $class
                ->map(static fn (string $entry): bool => Reflector::of($entry)->hasAttribute(Policy::class))
                ->getOrElse(false);

            if ($class->isDefined()) {
                $route->middleware(ShareEndpointRequest::class);
            }

            if ($isGuarded) {
                $route->middleware(AuthorizeRequest::class);
            }

            if ($passwords->isForRoute($route)) {
                $this->putPasswordLast($route);
            }

            if ($route->getName() === ReaderActionAddress::ROUTE) {
                $byName[] = $route;
            } else {
                $loaded->add($route);
            }
        }

        foreach ($byName as $route) {
            $loaded->add($route);
        }

        return $loaded;
    }
}
