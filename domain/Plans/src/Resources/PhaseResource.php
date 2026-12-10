<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesProjectRecord;
use App\Records\Models\NumberGroup;
use App\Records\ProjectRecordMetadata;
use App\Records\Resources\NumberGroupResource;
use Domain\Plans\Data\Concerns\IncludesActiveTaskCounts;
use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Models\Plan;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A phase as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class PhaseResource extends Resource
{
    use IncludesActiveTaskCounts;
    use IncludesProjectRecord;
    use IncludesTaskCounts;

    /**
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  RelatedResource<PlanResource>  $plan
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, PhaseVerificationResource>  $verifications
     */
    public function __construct(
        #[Hidden]
        public readonly ProjectRecordMetadata $projectRecord,
        #[Ulid]
        public readonly string $planId,
        public readonly string $title,
        public readonly int $revision,
        #[Hidden]
        public readonly PlanProgress $progress,
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[RelatedResourceOf(Plan::class)]
        public readonly RelatedResource $plan = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(PhaseVerificationResource::class)]
        public readonly Collection $verifications = new Collection(),
    ) {}
}
