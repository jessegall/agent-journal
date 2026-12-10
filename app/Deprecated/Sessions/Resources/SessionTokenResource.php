<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A session token as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SessionTokenResource extends Resource
{
    /**
     * @param  RelatedResource<AgentSessionResource>  $session
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentSessionId,
        public readonly CarbonImmutable|null $revokedAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $session = new RelatedResource(),
    ) {}
}
