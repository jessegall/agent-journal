<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\AgentTexts;
use App\Agents\Jobs\RunSession;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Support\ActorReference;
use App\Values\AgentText;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Asks an agent to look at what is new for it: an agent whose session is idle gets a queued run whose prompt is to
 * read and answer its new messages, and one whose session was ended gets a new session for that run; a run still going
 * finds them through its hooks; an agent that never ran, or a retired one, runs none.
 */
final readonly class ActorAttention implements ActorAttentionContract
{
    public function __construct(private Dispatcher $jobs, private AgentTexts $texts) {}

    public function request(ActorReference $actor, AttentionOrigin $origin): AttentionOutcome
    {
        if (! $actor->isAgent()) {
            return AttentionOutcome::noRuntime();
        }

        if (! self::canRun($actor->id)) {
            return AttentionOutcome::noRuntime();
        }

        $prompt = $this->texts->render(AgentText::of('core.messages.attention'));
        $this->jobs->dispatch(new RunSession($actor->id, $prompt));

        return AttentionOutcome::accepted($origin->keyFor($actor), 0);
    }

    /**
     * Whether the agent runs a session, or ran one before and is not retired, so a new one can start like it.
     */
    private static function canRun(string $agentId): bool
    {
        if (AgentSession::findLiveOf($agentId) !== null) {
            return true;
        }

        return AgentSession::findLatestOf($agentId) !== null
            && Agent::findWithId($agentId)->map(fn (Agent $agent) => ! $agent->isRetired())->getOrElse(false);
    }
}
