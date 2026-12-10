<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventProducers\Senders;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Results\AfterCommit;
use Generator;
use Tests\Fixtures\EventProducers\Events\FixtureChanged;

/**
 * A sender the list does not name, which yields its event through a variable, a method of its own and AfterCommit:
 * every send is found.
 */
final readonly class YieldingSender
{
    use InteractsWithBus;

    /**
     * @return Generator<int, FixtureChanged|AfterCommit, mixed, void>
     */
    public function send(string $taskId): Generator
    {
        $changed = new FixtureChanged($taskId);

        yield $changed;

        yield from $this->changesOf($taskId);

        yield $this->afterCommit(new FixtureChanged($taskId));
    }

    /**
     * @return list<FixtureChanged>
     */
    private function changesOf(string $taskId): array
    {
        return [new FixtureChanged($taskId)];
    }
}
