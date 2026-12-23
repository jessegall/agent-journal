<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Secrets\Models\Secret;

/**
 * Says which agents can use a secret: its owner shared it with the agent, or put its token in a chat of the agent.
 */
final readonly class SecretAccess
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private SharedSecretReader $shared,
    ) {}

    /**
     * Whether the agent can use the secret.
     */
    public function isOpenTo(Secret $secret, string $agentId): bool
    {
        if (in_array($secret->id, $this->shared->idsFor($agentId), true)) {
            return true;
        }

        $filters = MessageFilters::acrossInboxes()
            ->forActor($this->actors->actorOf($agentId))
            ->writtenWith($secret->actor_id, $secret->asResource()->token())
            ->first(1);

        return $this->inboxes->messageHeaders($filters)->isNotEmpty();
    }
}
