<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\CurrentAgentRuntimes;
use App\Sessions\AgentTurnRequests;
use App\Support\ActorReference;

/**
 * Asks the actor's current runtime for a turn through RequestTurn, keyed by the origin, or reports that it runs in none.
 */
final readonly class ActorAttention implements ActorAttentionContract
{
    public function __construct(
        private CurrentAgentRuntimes $runtimes,
        private AgentTurnRequests $turnRequests,
    ) {}

    public function request(ActorReference $actor, AttentionOrigin $origin): AttentionOutcome
    {
        $runtime = $this->runtimes->currentFor($actor);

        if ($runtime->isEmpty()) {
            return AttentionOutcome::noRuntime();
        }

        $target = $runtime->get()->target;
        $receipt = $this->turnRequests->request($target, $origin->keyFor($actor));

        return AttentionOutcome::accepted($receipt->requestId, $receipt->sequence);
    }
}
