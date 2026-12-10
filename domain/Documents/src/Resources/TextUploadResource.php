<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Documents\Enums\UploadType;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A text upload as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TextUploadResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, TextUploadChunkResource>  $chunks
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        public readonly UploadType $type,
        public readonly int $bytes,
        public readonly int $receivedBytes,
        public readonly int $nextIndex,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $sealedAt,
        public readonly CarbonImmutable|null $consumedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(TextUploadChunkResource::class)]
        public readonly Collection $chunks = new Collection(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
