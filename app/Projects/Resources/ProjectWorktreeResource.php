<?php

declare(strict_types=1);

namespace App\Projects\Resources;

use App\Projects\Enums\ProjectWorktreeStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project worktree as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProjectWorktreeResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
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
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
