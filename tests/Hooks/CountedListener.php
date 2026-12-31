<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Tests\Hooks\Counting\WorkCounts;

/**
 * Stands before a listener of the journal and counts what it takes each time.
 */
final readonly class CountedListener
{
    public function __construct(private object $listener, private WorkCounts $counts) {}

    /**
     * Anything else that is asked of the listener, such as whether it acts on an event.
     *
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->listener->{$method}(...$arguments);
    }

    public function handle(object $event): void
    {
        $name = class_basename($this->listener);

        $this->counts->count('listeners', $name);
        $this->counts->begin();

        try {
            $this->listener->handle($event);
        } finally {
            $this->counts->finish("listener {$name}");
        }
    }
}
