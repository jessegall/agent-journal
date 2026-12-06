<?php

declare(strict_types=1);

namespace App\Agents\Resources;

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
 * One project an agent works in, in its mode, and whether it is the main one.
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

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        #[Hidden]
        public readonly AgentProjectChoiceData $projectChoice,
        public readonly bool $isMain,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
