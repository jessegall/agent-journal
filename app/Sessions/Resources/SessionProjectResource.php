<?php

declare(strict_types=1);

namespace App\Sessions\Resources;

use App\Agents\Data\AgentProjectChoiceData;
use App\Data\Concerns\HydratesComputedModelValue;
use App\Projects\Enums\WorkspaceMode;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project a session works in, its folder and mode, and when its container took it and gave it back.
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
    ) {}
}
