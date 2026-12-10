<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A session's kept driver: the generation that runs its turns between them.
 *
 * @deprecated
 */
#[TypeScript]
final class SessionDriverResource extends Resource
{
    /**
     * @param  RelatedResource<AgentSessionResource>  $session
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $sessionId,
        public readonly string $generation,
        public readonly DriverLifecycle $lifecycle,
        public readonly string|null $resumeId,
        public readonly string|null $activeTurnId,
        public readonly CarbonImmutable|null $idleSince = null,
        public readonly CarbonImmutable|null $idleDueAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $session = new RelatedResource(),
    ) {}
}
