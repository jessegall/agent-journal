<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Enums\ShellCommandGroup;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A program's classification as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShellCommandClassificationResource extends Resource
{
    use IncludesActorFields;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        public readonly string $program,
        public readonly ShellCommandGroup $group,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly ReaderDefinition|null $reader,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
