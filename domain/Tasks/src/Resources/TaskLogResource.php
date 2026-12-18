<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A task's log line as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TaskLogResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $taskId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $text
     * @param  bool  $isImportant
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<TaskResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly bool $isImportant,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Task::class)]
        public readonly Option $root,
    ) {}
}
