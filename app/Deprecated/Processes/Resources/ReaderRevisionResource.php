<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Dtos\ReaderRequest;
use App\Deprecated\Processes\Resources\Concerns\IncludesReaderRequest;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Shell\Resources\ShellRequestResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Resources\OutputAssessmentResource;
use App\Deprecated\Processes\Resources\ReaderProofResource;
use App\Deprecated\Processes\Resources\ReaderPositionResource;
use App\Deprecated\Processes\Resources\ResultReceiptResource;

/**
 * A reader revision as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ReaderRevisionResource extends Resource
{
    use IncludesActorFields;
    use IncludesReaderRequest;

    /**
     * @param  Collection<int, OutputAssessmentResource>  $outputAssessments
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, ReaderProofResource>  $proofs
     * @param  Collection<int, ReaderPositionResource>  $readerPositions
     * @param  Collection<int, ResultReceiptResource>  $resultReceipts
     * @param  RelatedResource<ShellRequestResource>  $shellRequest
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ReaderRequest $readerRequest,
        public readonly int $declarationRevision,
        public readonly string $operation,
        public readonly string $contractLabel,
        #[Hidden]
        public readonly ReaderDefinition $definition,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly CarbonImmutable $createdAt,
        #[DataCollectionOf(OutputAssessmentResource::class)]
        public readonly Collection $outputAssessments = new Collection(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(ReaderProofResource::class)]
        public readonly Collection $proofs = new Collection(),
        #[DataCollectionOf(ReaderPositionResource::class)]
        public readonly Collection $readerPositions = new Collection(),
        #[DataCollectionOf(ResultReceiptResource::class)]
        public readonly Collection $resultReceipts = new Collection(),
        #[RelatedResourceOf(ShellRequest::class)]
        public readonly RelatedResource $shellRequest = new RelatedResource(),
    ) {}
}
