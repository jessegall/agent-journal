<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Concerns\IdentifiesActor;
use App\Actors\Contracts\Actor;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Sessions\Enums\TransportProfileType;
use Carbon\CarbonImmutable;

/**
 * Who is calling in this request: the agent, its journal session, the signed call and the session's last heartbeat. It lives
 * for one request only.
 *
 * @deprecated
 */
final readonly class AgentContext implements Actor
{
    use IdentifiesActor;

    public function __construct(
        public string $agentId,
        public string $sessionId,
        public SignedCall $call,
        public CarbonImmutable|null $lastHeartbeatAt,
        public TransportProfileType $transport,
    ) {}

    /**
     * The context of a call signed for this session; every session reaches the journal over MCP until starts are
     * rebuilt.
     */
    public static function ofSession(AgentSession $session, SignedCall $call): self
    {
        return new self(
            $session->agent_id,
            $session->id,
            $call,
            $session->last_heartbeat_at,
            TransportProfileType::Mcp,
        );
    }

    /**
     * Whether the session's stored heartbeat, read when the call was authenticated, is missing or older than the cutoff.
     */
    public function isHeartbeatOlderThan(CarbonImmutable $cutoff): bool
    {
        return $this->lastHeartbeatAt === null || $this->lastHeartbeatAt->lessThan($cutoff);
    }

    public function actorType(): string
    {
        return Agent::storedType();
    }

    public function actorId(): string
    {
        return $this->agentId;
    }
}
