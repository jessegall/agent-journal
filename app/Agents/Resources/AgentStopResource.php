<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent stop as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class AgentStopResource extends Resource
{
    /**
     * @param  RelatedResource<AgentResource>  $agent
     * @param  RelatedResource<AgentSessionResource>  $session
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $agent = new RelatedResource(),
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $session = new RelatedResource(),
    ) {}
}
