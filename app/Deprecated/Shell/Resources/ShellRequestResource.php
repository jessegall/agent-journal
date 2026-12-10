<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Resources\ReaderProofResource;
use App\Deprecated\Processes\Resources\ReaderRevisionResource;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Models\RuleProposal;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Shell\Resources\EvidencePermitResource;
use App\Deprecated\Shell\Resources\RuleProposalRevisionResource;
use App\Deprecated\Shell\Resources\RuleProposalResource;

/**
 * A shell request as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShellRequestResource extends Resource
{
    use IncludesActorFields;
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, EvidencePermitResource>  $consumedSamplingPermitsNewestFirst
     * @param  Collection<int, EvidencePermitResource>  $evidencePermits
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, RuleProposalRevisionResource>  $proposalRevisions
     * @param  Collection<int, ReaderProofResource>  $readerProofs
     * @param  Collection<int, ReaderRevisionResource>  $readerRevisions
     * @param  RelatedResource<RuleProposalResource>  $ruleProposal
     * @param  Collection<int, RuleProposalResource>  $ruleProposals
     * @param  Collection<int, SegmentRunResource>  $sampledSegments
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $operation,
        public readonly string $sourceExcerpt,
        public readonly string $sourceLine,
        public readonly string $workingFolder,
        public readonly RequestPauseReason $pauseReason,
        public readonly RequestStatus $status,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(EvidencePermitResource::class)]
        public readonly Collection $consumedSamplingPermitsNewestFirst = new Collection(),
        #[DataCollectionOf(EvidencePermitResource::class)]
        public readonly Collection $evidencePermits = new Collection(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(RuleProposalRevisionResource::class)]
        public readonly Collection $proposalRevisions = new Collection(),
        #[DataCollectionOf(ReaderProofResource::class)]
        public readonly Collection $readerProofs = new Collection(),
        #[DataCollectionOf(ReaderRevisionResource::class)]
        public readonly Collection $readerRevisions = new Collection(),
        #[RelatedResourceOf(RuleProposal::class)]
        public readonly RelatedResource $ruleProposal = new RelatedResource(),
        #[DataCollectionOf(RuleProposalResource::class)]
        public readonly Collection $ruleProposals = new Collection(),
        #[DataCollectionOf(SegmentRunResource::class)]
        public readonly Collection $sampledSegments = new Collection(),
    ) {}
}
