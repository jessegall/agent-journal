<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorAttention;
use App\Actors\Contracts\ActorGuidance as ActorGuidanceContract;
use App\Actors\Contracts\AgentTexts;
use App\Agents\Data\AgentText;
use App\Models\Agents\PendingAgentMessage;
use App\Support\ActorReference;

/**
 * Keeps guidance as a message for the actor's next hook and asks for its attention, so a sleeping actor turn requests to it.
 */
final readonly class ActorGuidance implements ActorGuidanceContract
{
    public function __construct(private ActorAttention $attention, private AgentTexts $texts) {}

    public function retain(ActorReference $actor, AgentText $guidance, string $key): void
    {
        $origin = AttentionOrigin::guidance($key);
        $text = $this->texts->render($guidance);
        PendingAgentMessage::createMany($actor, $origin, [$text]);
        $this->attention->request($actor, $origin);
    }
}
