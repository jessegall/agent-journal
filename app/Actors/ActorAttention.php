<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\AgentTexts;
use App\Agents\AgentRunService;
use App\Docker\Contracts\Docker;
use App\Models\Agents\AgentSession;
use App\Support\ActorReference;
use App\Values\AgentText;

/**
 * Asks an agent to look at what is new for it: an agent whose session is idle gets a run that tells it to read and
 * answer its new messages; one whose run still goes hears it on that run's hooks; an agent with no session runs none.
 */
final readonly class ActorAttention implements ActorAttentionContract
{
    public function __construct(private AgentRunService $runs, private Docker $docker, private AgentTexts $texts) {}

    public function request(ActorReference $actor, AttentionOrigin $origin): AttentionOutcome
    {
        if (! $actor->isAgent()) {
            return AttentionOutcome::noRuntime();
        }

        $session = AgentSession::findLiveOf($actor->id);

        if ($session === null) {
            return AttentionOutcome::noRuntime();
        }

        if ($session->container_id === null || ! $this->docker->isRunning($session->container_id)) {
            $this->runs->run($session, $this->texts->render(AgentText::of('core.messages.attention')));
        }

        return AttentionOutcome::accepted($origin->keyFor($actor), 0);
    }
}
