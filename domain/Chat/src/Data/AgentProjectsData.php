<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Agents\Resources\AgentProjectResource;
use App\Deprecated\Projects\Data\ProjectChoiceData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class AgentProjectsData extends Data
{
    /**
     * @param  list<AgentProjectResource>  $assigned
     * @param  list<ProjectChoiceData>  $choices
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly int $revision,
        #[DataCollectionOf(AgentProjectResource::class)]
        public readonly array $assigned,
        #[DataCollectionOf(ProjectChoiceData::class)]
        public readonly array $choices,
        public readonly bool $isTerminal,
        public readonly string|null $terminalPath = null,
        public readonly string|null $terminalHost = null,
    ) {}
}
