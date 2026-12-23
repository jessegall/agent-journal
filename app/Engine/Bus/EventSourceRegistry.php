<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventSource;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Bus\Exceptions\EventSourceConflict;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;

/**
 * The facts of every event whose domain gives them.
 */
final readonly class EventSourceRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * Whether a domain gives the facts of the event.
     */
    public function knows(BusMessage $event): bool
    {
        return array_key_exists($event::class, $this->classes());
    }

    /**
     * What happened, once for each record it happened in; nothing for an event no domain gives the facts of.
     *
     * @param  BusMessage  $event
     * @return list<EventRouteData>
     */
    public function routesOf(BusMessage $event): array
    {
        return $this->sourceOf($event)
            ->map(static fn (EventSource $source): array => $source->routesOf($event))
            ->getOrElse([]);
    }

    /**
     * What happened, as far as the actor may read it.
     *
     * @param  BusMessage  $event
     * @param  Actor  $actor
     * @return list<EventRouteData>
     */
    public function routesFor(BusMessage $event, Actor $actor): array
    {
        return $this->sourceOf($event)
            ->map(static fn (EventSource $source): array => $source->routesFor($event, $actor))
            ->getOrElse([]);
    }

    /**
     * What led to the event; none when a person started it.
     *
     * @param  BusMessage  $event
     * @return Option<ChainData>
     */
    public function chainOf(BusMessage $event): Option
    {
        return Option::fromValue(array_first($this->routesOf($event)))
            ->flatMap(static fn (EventRouteData $route): Option => $route->chain);
    }

    /**
     * What gives the facts of the event; none when no domain does.
     *
     * @param  BusMessage  $event
     * @return Option<EventSource>
     */
    private function sourceOf(BusMessage $event): Option
    {
        return Option::fromArraysValue($this->classes(), $event::class)
            ->map(static fn (JournalClass $class): EventSource => $class->make());
    }

    /**
     * The class that gives the facts of each event, by the event.
     *
     * @return array<string, JournalClass<EventSource>>
     */
    private function classes(): array
    {
        return $this->journal->extensions()
            ->implementing(EventSource::class)
            ->keyedBy(SourceOf::class, 'event', EventSourceConflict::twoSources(...));
    }
}
