<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\AgentTexts;
use App\Agents\Data\AgentText;
use App\Agents\Jobs\RunSession;
use App\Events\Sessions\TurnWorkArrived;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Sessions\Data\TurnRequest;
use App\Support\ActorReference;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Events\Dispatcher as Events;

/**
 * Asks an agent to look at what is new for it: an agent whose session is idle gets a queued run whose prompt is to
 * read and answer its new messages, and one whose session was ended gets a new session for that run; a run still going
 * finds them through its hooks; an agent that never ran, or a retired one, runs none.
 */
final readonly class ActorAttention implements ActorAttentionContract
{
    public function __construct(private Dispatcher $jobs, private Events $events, private AgentTexts $texts) {}

    public function request(ActorReference $actor, AttentionOrigin $origin): AttentionOutcome
    {
        if (! $actor->isAgent()) {
            return AttentionOutcome::noRuntime();
        }

        $session = self::resumableSession($actor->id);

        if ($session === null) {
            return AttentionOutcome::noRuntime();
        }

        $prompt = $this->texts->render(AgentText::of('core.messages.attention'));
        $key = $origin->keyFor($actor);

        // A running session's turn state keeps the work until a turn answers it; an ended one is started again.
        if ($session->isActive()) {
            $this->events->dispatch(new TurnWorkArrived($actor->id, $session->id, $key, $prompt));
        } else {
            $this->jobs->dispatch(new RunSession(TurnRequest::forSession($session, $prompt, [$key])));
        }

        return AttentionOutcome::accepted($origin->keyFor($actor), 0);
    }

    /**
     * The agent's running session, or its last one when it is not retired, so a new one can start like it; an agent
     * that never ran has none.
     */
    private static function resumableSession(string $agentId): AgentSession|null
    {
        $session = AgentSession::findLiveOf($agentId) ?? AgentSession::findLatestOf($agentId);

        $isAwake = Agent::findWithId($agentId)->map(fn (Agent $agent) => ! $agent->isRetired())->getOrElse(false);

        if ($session === null || ! $isAwake) {
            return null;
        }

        return $session;
    }
}
