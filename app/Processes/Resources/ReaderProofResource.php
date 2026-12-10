<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Dtos\ReaderRequest;
use App\Processes\Models\ReaderRevision;
use App\Processes\Resources\Concerns\IncludesReaderRequest;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Shell\Resources\RuleProposalRevisionResource;
use App\Shell\Resources\ShellRequestResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A reader proof as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ReaderProofResource extends Resource
{
    use IncludesActorFields;
    use IncludesReaderRequest;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<RuleProposalRevisionResource>  $proposalRevision
     * @param  RelatedResource<ReaderRevisionResource>  $readerRevision
     * @param  RelatedResource<ShellRequestResource>  $shellRequest
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ReaderRequest $readerRequest,
        #[Ulid]
        public readonly string $readerRevisionId,
        #[Ulid]
        public readonly string $ruleProposalRevisionId,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(RuleProposalRevision::class)]
        public readonly RelatedResource $proposalRevision = new RelatedResource(),
        #[RelatedResourceOf(ReaderRevision::class)]
        public readonly RelatedResource $readerRevision = new RelatedResource(),
        #[RelatedResourceOf(ShellRequest::class)]
        public readonly RelatedResource $shellRequest = new RelatedResource(),
    ) {}
}
