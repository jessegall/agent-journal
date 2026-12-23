<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Data\EventRouteData;

/**
 * The facts of an event that others may read; its own domain gives them.
 */
interface EventSource
{
    /**
     * What happened, once for each record it happened in; nothing when that is gone by now.
     *
     * @param  BusMessage  $event
     * @return list<EventRouteData>
     */
    public function routesOf(BusMessage $event): array;

    /**
     * What happened, as far as the actor may read it.
     *
     * @param  BusMessage  $event
     * @param  Actor  $actor
     * @return list<EventRouteData>
     */
    public function routesFor(BusMessage $event, Actor $actor): array;
}
