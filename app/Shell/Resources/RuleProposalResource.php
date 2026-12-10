<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Shell\Data\RuleScope;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Models\ShellRequest;
use App\Shell\Resources\Concerns\IncludesRuleScope;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule proposal as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RuleProposalResource extends Resource
{
    use IncludesAuthorFields;
    use IncludesRecordMetadata;
    use IncludesRuleScope;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, RuleProposalRevisionResource>  $revisions
     * @param  RelatedResource<ShellRequestResource>  $shellRequest
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly RuleScope $scope,
        #[Ulid]
        public readonly string|null $shellRequestId,
        public readonly string $program,
        public readonly string $operation,
        public readonly ProposalStatus $status,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly int $currentRevision,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(RuleProposalRevisionResource::class)]
        public readonly Collection $revisions = new Collection(),
        #[RelatedResourceOf(ShellRequest::class)]
        public readonly RelatedResource $shellRequest = new RelatedResource(),
    ) {}
}
