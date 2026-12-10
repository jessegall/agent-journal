<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Shell\Data\RuleScope;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Models\RuleRevision;
use App\Shell\Resources\Concerns\IncludesRuleScope;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A classification rule as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ClassificationRuleResource extends Resource
{
    use IncludesRecordMetadata;
    use IncludesRuleScope;

    /**
     * @param  RelatedResource<RuleRevisionResource>  $activeRevision
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly RuleScope $scope,
        #[Ulid]
        public readonly string $ruleId,
        #[Ulid]
        public readonly string $activeRevisionId,
        public readonly ClassificationStatus $status,
        public readonly string $stateReason,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(RuleRevision::class)]
        public readonly RelatedResource $activeRevision = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
