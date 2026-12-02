<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\ActorReference;
use Spatie\LaravelData\Dto;

/**
 * A task's direct waits both ways: the tasks it waits for, and the tasks it holds up.
 */
final class TaskWaits extends Dto
{
    /**
     * @param  list<TaskWaitLink>  $waitsFor
     * @param  list<TaskWaitLink>  $holdsUp
     */
    public function __construct(
        public readonly array $waitsFor,
        public readonly array $holdsUp,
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
