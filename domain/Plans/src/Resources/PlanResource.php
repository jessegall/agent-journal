<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesProjectRecord;
use App\Records\Concerns\IncludesRecordDescription;
use App\Records\Models\NumberGroup;
use App\Records\ProjectRecordMetadata;
use App\Records\RecordDescription;
use App\Records\Resources\NumberGroupResource;
use Domain\Plans\Data\Concerns\IncludesActiveTaskCounts;
use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\PlanReviewEdition;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class PlanResource extends Resource
{
    use IncludesActiveTaskCounts;
    use IncludesCreator;
    use IncludesProjectRecord;
    use IncludesRecordDescription;
    use IncludesTaskCounts;

    /**
     * @param  RelatedResource<PlanReviewEditionResource>  $currentApproval
     * @param  Collection<int, PlanGraphChangeResource>  $graphChanges
     * @param  RelatedResource<PlanReviewEditionResource>  $latestApproval
     * @param  RelatedResource<PlanReviewEditionResource>  $latestReview
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  Collection<int, PhaseResource>  $phases
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<PlanReviewEditionResource>  $requestedReview
     * @param  Collection<int, PlanReviewEditionResource>  $reviewEditions
     */
    public function __construct(
        #[Hidden]
        public readonly ProjectRecordMetadata $projectRecord,
        #[Hidden, MapInputName('recordDescription')]
        public readonly RecordDescription $description,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly PlanType $type,
        public readonly PlanStatus $status,
        public readonly string|null $finishNote,
        public readonly string|null $cancelReason,
        #[Hidden]
        public readonly PlanProgress $progress,
        #[RelatedResourceOf(PlanReviewEdition::class)]
        public readonly RelatedResource $currentApproval = new RelatedResource(),
        #[DataCollectionOf(PlanGraphChangeResource::class)]
        public readonly Collection $graphChanges = new Collection(),
        #[RelatedResourceOf(PlanReviewEdition::class)]
        public readonly RelatedResource $latestApproval = new RelatedResource(),
        #[RelatedResourceOf(PlanReviewEdition::class)]
        public readonly RelatedResource $latestReview = new RelatedResource(),
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[DataCollectionOf(PhaseResource::class)]
        public readonly Collection $phases = new Collection(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(PlanReviewEdition::class)]
        public readonly RelatedResource $requestedReview = new RelatedResource(),
        #[DataCollectionOf(PlanReviewEditionResource::class)]
        public readonly Collection $reviewEditions = new Collection(),
    ) {}
}
