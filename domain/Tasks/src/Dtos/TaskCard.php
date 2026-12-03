<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Projects\Dtos\ProjectOwner;
use App\Support\Assign\AssignmentHolder;
use Domain\Tasks\Data\TaskExecution;
use Domain\Tasks\Enums\TaskStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One task as a task list shows it: the task and its display number, its state, who holds it with the assignment
 * reference, if anyone, and who works on its run, if anyone.
 */
final class TaskCard extends Dto
{
    /**
     * @param  Option<AssignmentHolder>  $holder
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly Option $holder,
        public readonly TaskExecution|null $execution,
        public readonly ProjectOwner $owner,
    ) {}
}
