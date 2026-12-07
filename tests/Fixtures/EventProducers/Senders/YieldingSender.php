<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventProducers\Senders;

use Generator;
use Tests\Fixtures\EventProducers\Events\FixtureChanged;

/**
 * A sender the list does not name, which yields its event through a variable and through a method of its own: both
 * sends are found.
 */
final readonly class YieldingSender
{
    /**
     * @return Generator<int, FixtureChanged, mixed, void>
     */
    public function send(string $taskId): Generator
    {
        $changed = new FixtureChanged($taskId);

        yield $changed;

        yield from $this->changesOf($taskId);
    }

    /**
     * @return list<FixtureChanged>
     */
    private function changesOf(string $taskId): array
    {
        return [new FixtureChanged($taskId)];
    }
}
