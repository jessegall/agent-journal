<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Projects\Enums\WorkspaceMode;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project an agent works in, in its mode, and whether it is the main one.
 */
#[TypeScript]
final class AgentProjectResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $projectId,
        public readonly WorkspaceMode $mode,
        public readonly bool $isMain,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
