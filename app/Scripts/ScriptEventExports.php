<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\ListenerOwnership;
use App\Domains\DomainRegistry;
use App\States\Contracts\Events\Event;

final readonly class ScriptEventExports
{
    /** @var array<string, class-string<Event>> */
    public array $events;

    public function __construct(ListenerOwnership $ownership, DomainRegistry $domains)
    {
        $events = [];

        foreach ($ownership->eventClasses() as $event) {
            if (is_a($event, RepliedAtOnce::class, true)) {
                continue;
            }

            $owner = array_find($domains->all(), fn ($domain) => $domain->ownsName($event));

            if ($owner === null || $owner->exportsEvent($event)) {
                $events[ScriptCatalogue::nameOf($event)] = $event;
            }
        }

        ksort($events);
        $this->events = $events;
    }
}
