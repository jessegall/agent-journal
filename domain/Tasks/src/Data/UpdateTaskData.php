<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a task; a field left out is not changed.
 */
final class UpdateTaskData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $brief = new Optional(),
        public readonly TaskStatus|Optional $status = new Optional(),
        public readonly string|Optional $outcome = new Optional(),
    ) {}

    /**
     * The value with only its status given.
     */
    public static function fromTaskStatus(TaskStatus $status): self
    {
        return self::from(['status' => $status]);
    }
}
