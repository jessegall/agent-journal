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
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One wait of a blocked task, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TaskWaitResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $taskId
     * @param  string  $subjectId
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     * @param  string  $type
     * @param  Option<string>  $value
     * @param  bool  $isMet
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $problem
     * @param  bool  $needsUser
     * @param  Option<TaskResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $taskId,
        public readonly string $subjectId,
        public readonly string $actorId,
        public readonly Option $inboxId,
        public readonly string $type,
        public readonly Option $value,
        public readonly bool $isMet,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $problem,
        public readonly bool $needsUser,
        #[RelatedResourceOf(Task::class)]
        public readonly Option $root,
    ) {}
}
