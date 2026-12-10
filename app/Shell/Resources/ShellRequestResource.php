<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Processes\Resources\ReaderProofResource;
use App\Processes\Resources\ReaderRevisionResource;
use App\Processes\Resources\SegmentRunResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use App\Shell\Models\RuleProposal;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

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
