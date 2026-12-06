<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\ListenerOwnership;
use App\Scripts\Contracts\ScriptAvailable;
use App\States\Contracts\Events\Event;
use App\Support\Reflection\Reflector;

/**
 * The events a script may listen to: every event made for scripts, except the requests answered at once.
 */
final readonly class ScriptEventCatalogue
{
    /**
     * @var array<string, class-string<Event>>
     */
    public array $events;

    public function __construct(ListenerOwnership $ownership)
    {
        $events = [];

        foreach ($ownership->eventClasses() as $event) {
            if (! Reflector::extendsType($event, ScriptAvailable::class)
                || Reflector::extendsType($event, RepliedAtOnce::class)) {
                continue;
            }

            $events[ScriptCatalogue::nameOf($event)] = $event;
        }

        ksort($events);
        $this->events = $events;
    }
}
