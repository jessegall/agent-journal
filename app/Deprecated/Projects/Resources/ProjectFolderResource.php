<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project folder as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectFolderResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        public readonly string|null $sourceIdentity,
        public readonly int $generation,
        public readonly ProjectFolderStatus $status,
        public readonly string|null $diagnostic,
        public readonly bool $allowsDirectWrite,
        public readonly string|null $writeDiagnostic,
        public readonly bool $allowsWorktrees,
        public readonly string|null $worktreeDiagnostic,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
