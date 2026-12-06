<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Records\Concerns\IncludesWorkCard;
use App\Records\WorkCard;
use Spatie\LaravelData\Attributes\Hidden;
use Domain\Tasks\Data\TaskExecution;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Dto;

/**
 * One task as a task list shows it: the task and its display number, its state, who holds it with the assignment
 * reference, if anyone, and who works on its run, if anyone.
 */
final class TaskCard extends Dto
{
    use IncludesWorkCard;

    public function __construct(
        #[Hidden]
        public readonly WorkCard $work,
        public readonly TaskStatus $status,
        public readonly TaskExecution|null $execution,
    ) {}
}
