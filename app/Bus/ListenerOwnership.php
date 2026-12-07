<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Exceptions\InvalidListener;
use App\Domains\Attributes\DependsOn;
use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\States\Contracts\Events\Event;
use App\Support\ProjectCode;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * Finds the owners of listener and event declarations and checks their event permissions.
 */
final readonly class ListenerOwnership
{
    public const string CORE = 'Core';

    /**
     * @param  list<string>  $coreListenerFolders
     */
    public function __construct(
        private DomainRegistry $registry,
        private array $coreListenerFolders,
        private ReflectorFactory $reflectors,
        private string $corePath,
    ) {}

    public function assertOwnership(
        string $event,
        string $listener,
        string $method,
        DomainEntry|null $domain = null,
    ): void {
        $owner = $this->eventDomain($event, $listener);

        if ($this->canListenDirectly($domain, $owner, $event, $listener, $method)) {
            return;
        }

        if ($domain === null) {
            throw InvalidListener::privateEvent($listener, $method, $event, $owner->name);
        }

        if ($this->hasUndeclaredEventDependency($domain, $owner, $event, $listener)) {
            throw InvalidListener::notRequired($listener, $event, $owner->name);
        }
    }

    public function isOptionalEventMissing(string $event, string $listener): bool
    {
        $owner = $this->optionalEventOwner($event, $listener);

        return $owner !== null && ! $this->registry->has(DomainEntry::nameOf($owner));
    }

    private function optionalEventOwner(string $event, string $listener): string|null
    {
        $class = Str::before($listener, '@');
        $reflected = $this->reflectors->find($class);

        if ($reflected->isEmpty()) {
            return null;
        }

        $file = $reflected->get()->fileName()->getOrElse('');
        $owner = $this->domainHoldingListener($file);

        foreach ($reflected->get()->attributes(DependsOn::class) as $dependency) {
            $prefix = Str::beforeLast($dependency->domain, '\\').'\\';

            if ($this->hasMatchingOptionalDomain($owner, $dependency, $event, $prefix)) {
                return $dependency->domain;
            }
        }

        return null;
    }

    /**
     * @param  class-string  $class
     */
    public function stateDomain(string $class, string $listener, string $event): DomainEntry|null
    {
        $domain = $this->stateSource($this->reflectors->make($class)->fileName(), $listener, $event);
        $ownsClass = $this->ownsClass($domain, $class);

        if (! $ownsClass) {
            throw InvalidListener::unknownOwner($listener, $event);
        }

        return $domain;
    }

    /**
     * The domain that holds the file of a state's listener method; a method with no file has no owner.
     *
     * @param  Option<string>  $file
     *
     * @throws InvalidListener
     */
    public function stateSource(Option $file, string $listener, string $event): DomainEntry|null
    {
        if ($file->isEmpty()) {
            throw InvalidListener::unknownOwner($listener, $event);
        }

        $domain = array_find($this->registry->all(), fn (DomainEntry $entry) => $entry->holdsFile($file->get()));

        if ($this->hasNoRegisteredOwner($domain, $file)) {
            throw InvalidListener::unknownOwner($listener, $event);
        }

        return $domain;
    }

    /**
     * The domain whose Listeners folder holds the listener, or none for a listener in one of Core's folders.
     *
     * @param  class-string  $class
     *
     * @throws InvalidListener
     */
    public function listenerDomain(string $class, string $listener, string $event): DomainEntry|null
    {
        $file = $this->reflectors->make($class)->fileName()->getOrElse('');
        $domain = $this->domainHoldingListener($file);

        $isCoreListener = array_any(
            $this->coreListenerFolders,
            fn (string $folder) => str_starts_with($file, $folder.DIRECTORY_SEPARATOR),
        );

        if ($this->hasUnknownListenerOwner($domain, $isCoreListener)) {
            throw InvalidListener::unknownOwner($listener, $event);
        }

        return $domain;
    }

    /**
     * The domain that owns the event, or none for an event of Core.
     *
     * @throws InvalidListener
     */
    public function eventDomain(string $event, string $listener): DomainEntry|null
    {
        $domain = array_find($this->registry->all(), fn (DomainEntry $entry) => $entry->ownsName($event));

        if ($this->hasUnknownEventOwner($domain, $event)) {
            throw InvalidListener::unknownOwner($listener, $event);
        }

        return $domain;
    }

    public function domainHoldingListener(string $file): DomainEntry|null
    {
        return array_find($this->registry->all(), fn (DomainEntry $entry) => $entry->holdsListenerFile($file));
    }

    /**
     * Whether the type names a group of events, a base class or an interface an event implements, rather than one event.
     *
     * @param  class-string  $type
     */
    public static function isGroup(string $type): bool
    {
        $reflected = Reflector::of($type);

        return $type !== Event::class && ($reflected->isAbstract() || $reflected->isInterface());
    }

    /**
     * The events of a group: every event class of Core and of the domains that extends or implements it.
     *
     * @param  class-string  $group
     * @return list<class-string<Event>>
     */
    public function eventsOf(string $group): array
    {
        $eventClasses = array_filter(
            $this->eventClasses(),
            fn (string $event) => in_array($group, Reflector::of($event)->typeNames(), true),
        );

        return array_values($eventClasses);
    }

    /**
     * Every event class that Core's and each domain's Events folder holds.
     *
     * @return list<class-string<Event>>
     */
    public function eventClasses(): array
    {
        // Core keeps its events in each subject's Events folder, a domain in its one Events folder.
        $folders = [
            "{$this->corePath}/*/Events",
            "{$this->corePath}/*/Events/*",
            ...array_map(fn (DomainEntry $entry) => "{$entry->folder}/Events", $this->registry->all()),
        ];

        $eventsByFolder = array_map(fn (string $folder) => ProjectCode::in($folder, Event::class), $folders);

        return array_merge([], ...$eventsByFolder);
    }

    /**
     * Whether the listener takes a group the event belongs to: an event joins a group by implementing it, so the group's
     * listeners hear it.
     */
    private function listensThroughOpenGroup(
        string $event,
        string $listener,
        string $method,
    ): bool {
        $listenerClass = Str::before($listener, '@');

        if (! Reflector::exists($listenerClass)) {
            return false;
        }

        $handler = $this->reflectors->make($listenerClass)->method($method);
        $group = $handler->firstParameterClass()->getOrElse('');

        if ($this->hasInvalidGroupEvent($group, $event)) {
            return false;
        }

        return true;
    }

    /**
     * @param  class-string  $class
     */
    private function ownsClass(DomainEntry|null $domain, string $class): bool
    {
        if ($domain === null) {
            return str_starts_with($class, 'App\\');
        }

        return $domain->ownsName($class);
    }

    /** @phpstan-assert-if-false !=null $owner */
    private function canListenDirectly(
        \App\Domains\DomainEntry|null $domain,
        \App\Domains\DomainEntry|null $owner,
        string $event,
        string $listener,
        string $method,
    ): bool
    {
        return $domain === $owner || $this->listensThroughOpenGroup($event, $listener, $method)
            || $owner === null;
    }

    private function hasUndeclaredEventDependency(
        \App\Domains\DomainEntry $domain,
        \App\Domains\DomainEntry $owner,
        string $event,
        string $listener,
    ): bool
    {
        return ! $domain->requiresDomain($owner) && $this->optionalEventOwner($event, $listener) !== $owner->className();
    }

    /** @phpstan-assert-if-true !=null $owner */
    private function hasMatchingOptionalDomain(
        \App\Domains\DomainEntry|null $owner,
        \App\Domains\Attributes\DependsOn $dependency,
        string $event,
        string $prefix,
    ): bool
    {
        return $owner !== null && in_array($dependency->domain, $owner->optionalRequires, true)
            && str_starts_with($event, $prefix);
    }

    /**
     * @param  \PhpOption\Option<*>  $file
     * @phpstan-assert-if-true =null $domain
     */
    private function hasNoRegisteredOwner(\App\Domains\DomainEntry|null $domain, \PhpOption\Option $file): bool
    {
        return $domain === null && ! str_starts_with($file->get(), $this->corePath.DIRECTORY_SEPARATOR);
    }

    /** @phpstan-assert-if-true =null $domain */
    private function hasUnknownListenerOwner(\App\Domains\DomainEntry|null $domain, bool $isCoreListener): bool
    {
        return $domain === null && ! $isCoreListener;
    }

    /** @phpstan-assert-if-true =null $domain */
    private function hasUnknownEventOwner(\App\Domains\DomainEntry|null $domain, string $event): bool
    {
        return $domain === null && stripos($event, 'App\\') !== 0;
    }

    private function hasInvalidGroupEvent(string $group, string $event): bool
    {
        return ! Reflector::exists($group) || ! self::isGroup($group)
            || ! Reflector::exists($event) || ! in_array($group, $this->reflectors->make($event)->typeNames(), true);
    }
}
