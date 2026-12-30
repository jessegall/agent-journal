<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

/**
 * Reads which groups of events a live value of a page is read again for.
 */
trait ReadsListenedEvents
{
    /**
     * The names of the groups, each once, whichever record they are listened to in.
     *
     * @param  string  $address
     * @param  string  $value
     * @return list<string>
     */
    private function groupsListenedFor(string $address, string $value): array
    {
        $listeners = $this->get($address)->viewData('page')['liveProps'][$value]['listeners'] ?? [];
        $events = array_merge([], ...array_column($listeners, 'events'));
        $groups = array_map(static fn (string $event): string => ltrim(explode('@', $event)[0], '.'), $events);

        return array_values(array_unique($groups));
    }
}
