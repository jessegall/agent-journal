<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesNumberFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\Models\NumberGroup;
use App\Records\RecordMetadata;
use App\Records\RecordNumber;
use App\Records\Resources\NumberGroupResource;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Models\RecordSettlement;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentResource extends Resource
{
    use IncludesCreator;
    use IncludesNumberFields;
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, DocumentCloseResource>  $closes
     * @param  Collection<int, DocumentCloseResource>  $closesLastFirst
     * @param  RelatedResource<DocumentRevisionResource>  $currentPublishedRevision
     * @param  RelatedResource<DocumentRevisionResource>  $currentRevision
     * @param  RelatedResource<DocumentDraftResource>  $draft
     * @param  RelatedResource<RecordSettlementResource>  $lastSettlement
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, RetainedDraftResource>  $retainedDrafts
     * @param  Collection<int, DocumentRevisionResource>  $revisions
     * @param  Collection<int, RecordSettlementResource>  $settlements
     */
    public function __construct(
        #[Ulid]
        public readonly string|null $projectId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly AttentionStatus $attention,
        #[Ulid]
        public readonly string|null $currentRevisionId,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(DocumentCloseResource::class)]
        public readonly Collection $closes = new Collection(),
        #[DataCollectionOf(DocumentCloseResource::class)]
        public readonly Collection $closesLastFirst = new Collection(),
        #[RelatedResourceOf(DocumentRevision::class)]
        public readonly RelatedResource $currentPublishedRevision = new RelatedResource(),
        #[RelatedResourceOf(DocumentRevision::class)]
        public readonly RelatedResource $currentRevision = new RelatedResource(),
        #[RelatedResourceOf(DocumentDraft::class)]
        public readonly RelatedResource $draft = new RelatedResource(),
        #[RelatedResourceOf(RecordSettlement::class)]
        public readonly RelatedResource $lastSettlement = new RelatedResource(),
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(RetainedDraftResource::class)]
        public readonly Collection $retainedDrafts = new Collection(),
        #[DataCollectionOf(DocumentRevisionResource::class)]
        public readonly Collection $revisions = new Collection(),
        #[DataCollectionOf(RecordSettlementResource::class)]
        public readonly Collection $settlements = new Collection(),
    ) {}
}
