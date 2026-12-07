<?php

declare(strict_types=1);

namespace App\Providers;

use App\Agents\States\Delivery\StateEventDelivery;
use App\Bus\AvailableListener;
use App\Bus\Contracts\PipelineRunner;
use App\Bus\Exceptions\InvalidListener;
use App\Bus\ListenerOwnership;
use App\Bus\ListenerRegistry;
use App\Domains\DomainRegistry;
use App\Domains\ScriptClassRegistry;
use App\States\Declarations\BehaviourTypeRegistry;
use App\States\Declarations\StateEventDeclaration;
use App\States\Declarations\StateEventRegistry;
use App\States\Declarations\StateMethod;
use App\States\Declarations\StateMethodRegistry;
use App\States\Engine\Enums\ListenerLane;
use App\States\ScriptEventCatalogue;
use App\States\ScriptState;
use App\States\StateListenerDeclarationCollector;
use App\States\StateTypeCatalogue;
use App\Support\Bootstrap\CoreListenerFolderList;
use App\Support\Files\Contracts\FileService;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Registration\ListenerRegistration;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Foundation\Support\Providers\EventServiceProvider;
use PhpOption\Option;

/**
 * The one place listeners are registered: it discovers the Listeners folders of Core and every domain, and lets
 * through only the pairs the listener policy allows, on a fresh boot, when the event cache is written and when a
 * cached map is read.
 */
final class DomainEventServiceProvider extends EventServiceProvider
{
    public const string STATE_EVENTS = '@state-events';

    /**
     * The mark of a cache built with the transaction lane, so a cache from before it fails loudly.
     */
    public const string LANES = '@listener-lanes';

    public const string LANES_VERSION = 'required-and-public-1';

    /**
     * The raw listeners discovered by this provider, by folder set.
     *
     * @var array<string, array<string, list<string>>>
     */
    private array $discovered = [];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(ScriptEventCatalogue::class, fn () => $this->scriptEvents());
    }

    private function scriptEvents(): ScriptEventCatalogue
    {
        $ownership = $this->listenerOwnership();
        $classes = $this->app->make(ScriptClassRegistry::class);

        return new ScriptEventCatalogue($ownership, $classes);
    }

    public function boot(): void
    {
        $this->app->booted(fn () => $this->registerStateDeliveries());
    }

    public function shouldDiscoverEvents(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     *
     * @throws InvalidListener
     */
    public function discoverEvents(): array
    {
        $events = [
            ...$this->discoverOrdinaryEvents(),
            self::LANES => [self::LANES_VERSION],
        ];

        if (! $this->app->isBooted()) {
            return $events;
        }

        $stateEventEntries = $this->stateEvents()->cacheEntries();

        if (! $this->hasStateEventEntries($stateEventEntries)) {
            return $events;
        }

        return [
            ...$events,
            self::STATE_EVENTS => $stateEventEntries,
        ];
    }

    /**
     * The checked map as the dispatcher registers it, from discovery or the cache alike, with each domain listener
     * gated by its domain's availability.
     *
     * @return array<string, list<string|AvailableListener>>
     *
     * @throws InvalidListener
     */
    public function getEvents(): array
    {
        if ($this->app->eventsAreCached()) {
            $events = $this->cachedEvents();
            unset($events[self::STATE_EVENTS], $events[self::LANES]);
            $registry = $this->policy()->registerCached($events);
        } else {
            $events = array_merge_recursive($this->discoverOrdinaryEvents(), $this->listens());
            $registry = $this->policy()->registerDiscovered($events);
        }

        $this->app->instance(ListenerRegistry::class, $registry);

        return $registry->byEvent(ListenerLane::AfterCommit);
    }

    private function registerStateDeliveries(): void
    {
        $states = $this->stateEvents();

        if ($this->app->eventsAreCached()) {
            $events = $this->cachedEvents();

            if ($this->hasStaleStateEvents($events, $states)) {
                throw InvalidListener::stateCacheChanged();
            }
        }

        $this->app->instance(StateEventRegistry::class, $states);
        $dispatcher = $this->app->make(Dispatcher::class);

        foreach ($states->eventClasses() as $event) {
            $wired = Option::fromArraysValue($dispatcher->getRawListeners(), $event)->getOrElse([]);
            $isDelivered = is_array($wired) && in_array(StateEventDelivery::LISTENER, $wired, true);

            if (! $isDelivered) {
                $dispatcher->listen($event, StateEventDelivery::LISTENER);
            }
        }
    }

    private function stateEvents(): StateEventRegistry
    {
        $ownership = $this->listenerOwnership();
        $reflectors = $this->app->make(ReflectorFactory::class);

        $files = $this->app->make(FileService::class);
        $behaviours = new BehaviourTypeRegistry($reflectors, $files);
        $declarations = new StateListenerDeclarationCollector($ownership, $reflectors, $behaviours);
        $snapshot = $this->app->make(StateTypeCatalogue::class)->registrationSnapshot();

        $native = $declarations->declarations($snapshot, $this->app->make(StateMethodRegistry::class));
        $scripted = StateMethod::scripted(ScriptState::class, 'handleFact');
        $events = $this->app->make(ScriptEventCatalogue::class)->events;

        $classes = array_values($events);
        $scriptType = StateTypeCatalogue::keyOf(ScriptState::class);

        $scriptDeclarations = array_map(
            fn (string $event) => new StateEventDeclaration($event, $scripted, ListenerOwnership::CORE, $scriptType),
            $classes,
        );

        return $native->with($scriptDeclarations);
    }

    /**
     * @return array<string, list<string>>
     */
    private function discoverOrdinaryEvents(): array
    {
        $folders = implode('|', $this->discoverEventsWithin());

        return $this->policy()->discover($this->discovered[$folders] ??= parent::discoverEvents());
    }

    /**
     * @return array<string, list<string>>
     */
    private function cachedEvents(): array
    {
        $cache = require $this->app->getCachedEventsPath();

        if ($this->hasNoProviderCache($cache)) {
            throw InvalidListener::cacheMissing(self::class);
        }

        $version = Option::fromArraysValue($cache, self::class)->flatMap(
            fn (array $provider) => Option::fromArraysValue($provider, self::LANES),
        )->getOrElse([]);
        $hasCurrentVersion = $version === [self::LANES_VERSION];

        if (! $hasCurrentVersion) {
            throw InvalidListener::cacheBeforeLanes();
        }

        return $cache[self::class];
    }

    /**
     * The Listeners folders of every domain and of Core.
     *
     * @return list<string>
     */
    public function discoverEventsWithin(): array
    {
        $domainFolders = $this->app->make(DomainRegistry::class)->listenerFolders();
        $coreFolders = $this->coreListenerFolders();

        return [
            ...$domainFolders,
            ...$coreFolders,
        ];
    }

    private function policy(): ListenerRegistration
    {
        return new ListenerRegistration($this->app->make(PipelineRunner::class), $this->listenerOwnership());
    }

    private function listenerOwnership(): ListenerOwnership
    {
        $registry = $this->app->make(DomainRegistry::class);

        $coreListenerFolders = $this->coreListenerFolders();
        $reflectors = $this->app->make(ReflectorFactory::class);

        return new ListenerOwnership(
            $registry,
            $coreListenerFolders,
            $reflectors,
            $this->app->path(),
        );
    }

    /**
     * Core's Listeners folders, and any a test adds through addEventDiscoveryPaths, which count as Core's.
     *
     * @return list<string>
     */
    private function coreListenerFolders(): array
    {
        $added = Option::fromValue(self::$eventDiscoveryPaths)->getOrElse([]);

        return [
            ...CoreListenerFolderList::all(),
            ...iterator_to_array($added, false),
        ];
    }

    /** @phpstan-assert-if-true !array{} $stateEventEntries */
    private function hasStateEventEntries(mixed $stateEventEntries): bool
    {
        return ! ($stateEventEntries === []);
    }

    /** @param  array<array-key, mixed>  $events */
    private function hasStaleStateEvents(array $events, \App\States\Declarations\StateEventRegistry $states): bool
    {
        return (Option::fromArraysValue($events, self::STATE_EVENTS)->getOrElse([])) !== $states->cacheEntries();
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $cache */
    private function hasNoProviderCache(mixed $cache): bool
    {
        return ! is_array($cache) || ! isset($cache[self::class]);
    }
}
