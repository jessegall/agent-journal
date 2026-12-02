<?php

declare(strict_types=1);

namespace Domain\Tasks\Values;

use App\Support\ActorReference;

/**
 * A task's direct waits both ways: the tasks it waits for, and the tasks it holds up.
 */
final readonly class TaskWaits
{
    /**
     * @param  list<TaskWaitLink>  $waitsFor
     * @param  list<TaskWaitLink>  $holdsUp
     */
    public function __construct(
        public array $waitsFor,
        public array $holdsUp,
    ) {}

    /**
     * Who skipped each skipped wait, on either side.
     *
     * @return list<ActorReference>
     */
    public function skippers(): array
    {
        return array_values(array_filter(array_map(
            fn (TaskWaitLink $link) => $link->skippedBy,
            [...$this->waitsFor, ...$this->holdsUp],
        )));
    }
}
