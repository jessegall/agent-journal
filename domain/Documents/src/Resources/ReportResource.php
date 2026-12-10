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
use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Dtos\PublicationText;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Models\RecordSettlement;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ReportResource extends Resource
{
    use IncludesCreator;
    use IncludesNumberFields;
    use IncludesPublicationText;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<RecordSettlementResource>  $lastSettlement
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, RecordSettlementResource>  $settlements
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Hidden]
        public readonly PublicationText $publicationText,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly CarbonImmutable $filedAt,
        public readonly AttentionStatus $attention,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(RecordSettlement::class)]
        public readonly RelatedResource $lastSettlement = new RelatedResource(),
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(RecordSettlementResource::class)]
        public readonly Collection $settlements = new Collection(),
    ) {}
}
