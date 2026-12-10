<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Models\Task;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task start wait as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TaskStartWaitResource extends Resource
{
    /**
     * @param  RelatedResource<TaskResource>  $task
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        public readonly int $version,
        public readonly TaskStartWaitEnd|null $endReason = null,
        public readonly CarbonImmutable|null $endedAt = null,
        #[RelatedResourceOf(Task::class)]
        public readonly RelatedResource $task = new RelatedResource(),
    ) {}
}
