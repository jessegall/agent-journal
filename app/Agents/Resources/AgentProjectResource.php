<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Models\Agent;
use App\Data\Concerns\HydratesComputedModelValue;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Projects\Resources\ProjectFolderResource;
use App\Projects\Resources\ProjectResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project an agent works in, in its mode, and whether it is the main one.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentProjectResource extends Resource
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
     * @param  RelatedResource<AgentResource>  $agent
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<ProjectFolderResource>  $readyFolder
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        #[Hidden]
        public readonly AgentProjectChoiceData $projectChoice,
        public readonly bool $isMain,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $agent = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(ProjectFolder::class)]
        public readonly RelatedResource $readyFolder = new RelatedResource(),
    ) {}
}
