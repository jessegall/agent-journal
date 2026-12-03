<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\Assign\AssignmentHolder;
use Domain\Tasks\Enums\TaskStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * One task as its read gives it: number, title, state and revision, who holds it and who works on its run, and its
 * long texts when the read asks for them.
 */
final class TaskDetails extends Data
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
        public readonly int $revision,
        public readonly Option $holder,
        public readonly TaskExecution|null $execution,
        public readonly TaskText|Optional $text,
    ) {}
}
