<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Resources\SessionTurnResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One restart of an agent's running session: the settings it applies, where it stands and why it failed.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentRestartResource extends Resource
{
    /**
     * @param  list<RestartSetting>  $settings
     * @param  RelatedResource<AgentResource>  $agent
     * @param  RelatedResource<AgentSessionResource>  $session
     * @param  RelatedResource<SessionTurnResource>  $turn
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $sessionId,
        public readonly array $settings,
        public readonly RestartStage $stage,
        public readonly CarbonImmutable $requestedAt,
        public readonly CarbonImmutable $killDueAt,
        public readonly CarbonImmutable|null $appliedAt = null,
        public readonly CarbonImmutable|null $settledAt = null,
        public readonly string|null $failure = null,
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $agent = new RelatedResource(),
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $session = new RelatedResource(),
        #[RelatedResourceOf(SessionTurn::class)]
        public readonly RelatedResource $turn = new RelatedResource(),
    ) {}
}
