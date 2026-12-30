<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Enums\TaskPriority;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new task is made with.
 */
final class CreateTaskData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $brief  none for a task made without one
     * @param  int  $priority
     * @param  Option<int>  $complexity
     * @param  list<string>  $messages  the ids of the messages the task comes from
     * @param  Option<string>  $holder  who has it, or anyone; none for whoever makes it
     * @param  Option<string>  $project  the project it is for, or no project; none for the one its maker works in
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        public readonly Option $brief,
        #[Between(TaskPriority::LOWEST, TaskPriority::PRIORITY_MAX)]
        public readonly int $priority = TaskPriority::Normal->value,
        #[Between(TaskComplexity::LOWEST, TaskComplexity::HIGHEST)]
        public readonly Option $complexity = new None(),
        #[Max(20)]
        #[ChildValue]
        public readonly array $messages = [],
        #[Max(191)]
        #[ChildValue]
        public readonly Option $holder = new None(),
        #[Max(191)]
        #[ChildValue]
        public readonly Option $project = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $brief
     * @param  int  $priority
     * @param  int|Option<int>|null  $complexity
     * @param  list<string>  $messages
     * @param  string|Option<string>|null  $holder
     * @param  string|Option<string>|null  $project
     * @return static
     */
    public static function new(
        string $title,
        string|Option|null $brief = null,
        int $priority = TaskPriority::Normal->value,
        int|Option|null $complexity = null,
        array $messages = [],
        string|Option|null $holder = null,
        string|Option|null $project = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
