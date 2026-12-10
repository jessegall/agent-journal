<?php

declare(strict_types=1);

namespace Domain\Sequences\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A sequence as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SequenceResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, SequenceRunResource>  $runs
     */
    public function __construct(
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $name,
        public readonly string $summary,
        public readonly int $version,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(SequenceRunResource::class)]
        public readonly Collection $runs = new Collection(),
    ) {}
}
