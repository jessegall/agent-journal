<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project a session works in, its folder and mode, and when its container took it and gave it back.
 *
 * @deprecated
 */
#[TypeScript]
final class SessionProjectResource extends Resource
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $projectId {
        get => $this->projectChoice->projectId;
    }

    #[Computed]
    public WorkspaceMode $mode {
        get => $this->projectChoice->mode;
    }

    /**
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<AgentSessionResource>  $session
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $sessionId,
        #[Hidden]
        public readonly AgentProjectChoiceData $projectChoice,
        #[Ulid]
        public readonly string $folderId,
        public readonly bool $isMain,
        public readonly string|null $worktree,
        public readonly CarbonImmutable|null $admittedAt,
        public readonly CarbonImmutable|null $releasedAt,
        public readonly string|null $startCommit,
        public readonly string|null $startBranch,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $session = new RelatedResource(),
    ) {}
}
