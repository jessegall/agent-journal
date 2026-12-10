<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Models\TaskDependency;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task wait history as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TaskDependencyHistoryResource extends Resource
{
    /**
     * @param  RelatedResource<TaskDependencyResource>  $dependency
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskDependencyId,
        public readonly TaskDependencyChange $change,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string|null $reason,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(TaskDependency::class)]
        public readonly RelatedResource $dependency = new RelatedResource(),
    ) {}
}
