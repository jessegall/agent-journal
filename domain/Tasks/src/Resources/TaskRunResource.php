<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskRunStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskRunResource extends Resource
{
    /**
     * @param  RelatedResource<TaskResource>  $task
     * @param  Collection<int, TaskCheckResource>  $taskChecks
     * @param  Collection<int, TaskHistoryEntryResource>  $taskHistoryEntries
     * @param  Collection<int, TaskLogEntryResource>  $taskLogEntries
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        public readonly int $runNumber,
        public readonly string $startedByType,
        #[Ulid]
        public readonly string $startedById,
        public readonly TaskRunStatus $status,
        public readonly string|null $outcome = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Task::class)]
        public readonly RelatedResource $task = new RelatedResource(),
        #[DataCollectionOf(TaskCheckResource::class)]
        public readonly Collection $taskChecks = new Collection(),
        #[DataCollectionOf(TaskHistoryEntryResource::class)]
        public readonly Collection $taskHistoryEntries = new Collection(),
        #[DataCollectionOf(TaskLogEntryResource::class)]
        public readonly Collection $taskLogEntries = new Collection(),
    ) {}
}
