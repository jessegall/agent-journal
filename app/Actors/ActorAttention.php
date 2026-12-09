<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Concerns\RequestsTurns;
use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\EditorInboxReader;
use App\Sessions\Events\TurnWorkArrived;
use Illuminate\Contracts\Events\Dispatcher as Events;

/**
 * Asks an agent to look at what is new for it: an agent whose session is idle gets a queued run whose prompt is to
 * read and answer its new messages, and one whose session was ended gets a new session for that run; a run still going
 * finds them through its hooks; an agent that never ran, or a retired one, runs none.
 */
final readonly class ActorAttention implements ActorAttentionContract
{
    use RequestsTurns;

    public function __construct(
        private Events $events,
        private AgentTextRenderer $texts,
        private EditorInboxReader $editors,
    ) {}

    public function request(ActorReference $actor, AttentionOrigin $origin): void
    {
        $this->requestTurnOf($actor, $origin)->forAll($this->deliver(...));
    }

    private function deliver(TurnWorkArrived $work): void
    {
        $this->events->dispatch($work);
    }
}
