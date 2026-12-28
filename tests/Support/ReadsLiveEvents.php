<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Reads after which events a page reads one of its live values again.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait ReadsLiveEvents
{
    /**
     * The names of the events, without the dot Echo puts before them.
     *
     * @param  string  $address
     * @param  string  $value
     * @return list<string>
     */
    protected function liveEventsOf(string $address, string $value): array
    {
        $live = $this->get($address)->assertOk()->viewData('page')['liveProps'][$value];
        $names = array_merge(...array_column($live['listeners'], 'events'));

        return array_values(array_unique(array_map(static fn (string $name): string => ltrim($name, '.'), $names)));
    }
}
