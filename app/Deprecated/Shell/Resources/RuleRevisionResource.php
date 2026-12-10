<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesApprover;
use App\Deprecated\Actors\Concerns\IncludesAuthorFields;
use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Resources\OutputAssessmentResource;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Shell\Resources\Concerns\IncludesRuleScope;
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
