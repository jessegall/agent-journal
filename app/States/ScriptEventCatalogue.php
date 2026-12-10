<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\ListenerOwnership;
use App\Domains\ScriptCatalogue;
use App\Domains\ScriptClassRegistry;
use App\States\Contracts\Events\Event;
use App\Support\Reflection\Reflector;

/**
 * The events a script may listen to: every event made for scripts, except the requests answered at once.
 *
 * @deprecated
 */
final readonly class ScriptEventCatalogue
{
    /**
     * @var array<string, class-string<Event>>
     */
    public array $events;

    public function __construct(ListenerOwnership $ownership, ScriptClassRegistry $classes)
    {
        $events = [];

        foreach ($ownership->eventClasses() as $event) {
            if ($this->hasUnexposedEventType($classes, $event)) {
                continue;
            }

            $events[ScriptCatalogue::nameOf($event)] = $event;
        }

        ksort($events);
        $this->events = $events;
    }

    private function hasUnexposedEventType(ScriptClassRegistry $classes, string $event): bool
    {
        return ! $classes->has($event)
            || Reflector::extendsType($event, RepliedAtOnce::class);
    }
}
