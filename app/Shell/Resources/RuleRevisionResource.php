<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesApprover;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Data\Concerns\HydratesComputedModelValue;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Resources\OutputAssessmentResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Shell\Data\RuleScope;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Resources\Concerns\IncludesRuleScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule revision as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RuleRevisionResource extends Resource
{
    use HydratesComputedModelValue;
    use IncludesApprover;
    use IncludesAuthorFields;
    use IncludesRuleScope;

    /**
     * @param  Collection<int, OutputAssessmentResource>  $outputAssessments
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<RuleProposalRevisionResource>  $proposalRevision
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly RuleScope $scope,
        #[Ulid]
        public readonly string $ruleId,
        public readonly int $revision,
        #[Ulid]
        public readonly string $ruleProposalRevisionId,
        #[Hidden]
        public readonly ActorReference $author,
        #[Hidden]
        public readonly ActorReference $approver,
        public readonly CarbonImmutable $approvedAt,
        #[DataCollectionOf(OutputAssessmentResource::class)]
        public readonly Collection $outputAssessments = new Collection(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(RuleProposalRevision::class)]
        public readonly RelatedResource $proposalRevision = new RelatedResource(),
    ) {}
}
