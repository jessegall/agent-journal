<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One page of a task's log lines, oldest first, with the sequence to read before for older lines and after for newer
 * ones while they remain.
 *
 * @deprecated
 */
final class TaskLogPage extends Dto
{
    /**
     * @param  list<TaskLogLine>  $lines
     */
    public function __construct(
        public readonly array $lines,
        public readonly int|null $olderBefore = null,
        public readonly int|null $newerAfter = null,
    ) {}
}
