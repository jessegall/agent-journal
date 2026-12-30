<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a task; a field left out is not changed.
 */
final class UpdateTaskData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $brief = new Optional(),
        public readonly TaskStatus|Optional $status = new Optional(),
        public readonly string|Optional $outcome = new Optional(),
        #[Between(TaskPriority::LOWEST, TaskPriority::PRIORITY_MAX)]
        public readonly int|Optional $priority = new Optional(),
        #[Between(TaskComplexity::LOWEST, TaskComplexity::HIGHEST)]
        public readonly int|Optional $complexity = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $brief = new Optional(),
        TaskStatus|Optional $status = new Optional(),
        string|Optional $outcome = new Optional(),
        int|Optional $priority = new Optional(),
        int|Optional $complexity = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromTaskStatus(TaskStatus $status): self
    {
        return self::new(status: $status);
    }

    /**
     * The brief and the outcome given here, but for one that is among the texts.
     *
     * @param  list<string>  $texts
     * @return list<string>
     */
    public function textsBeside(array $texts): array
    {
        $given = array_filter([$this->brief, $this->outcome], is_string(...));

        return array_values(array_diff($given, $texts));
    }

    /**
     * Whether a priority is given.
     */
    public function givesPriority(): bool
    {
        return ! $this->priority instanceof Optional;
    }
}
