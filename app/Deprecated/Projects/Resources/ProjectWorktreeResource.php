<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Resources;

use App\Agents\Models\Agent;
use App\Agents\Resources\AgentResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project worktree as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectWorktreeResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<AgentResource>  $agent
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $agentId,
        public readonly int $folderGeneration,
        public readonly string $branch,
        public readonly string|null $baseCommit,
        public readonly string $relativePath,
        public readonly ProjectWorktreeStatus $status,
        public readonly string|null $diagnostic,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $agent = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
