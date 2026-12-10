<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One page of a task's history, newest first, and the sequence to read before for the next page while older entries
 * remain.
 *
 * @deprecated
 */
final class TaskHistoryPage extends Dto
{
    /**
     * @param  list<TaskTransition>  $entries
     */
    public function __construct(
        public readonly array $entries,
        public readonly int|null $nextBefore = null,
    ) {}
}
