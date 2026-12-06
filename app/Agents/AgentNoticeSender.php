<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\AgentNoticeSender as AgentNoticesContract;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Events\TurnWorkArrived;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Hands a journal notice to the agent as a run of its live session, so the agent reads it at once; an agent with no
 * session gets none.
 */
final readonly class AgentNoticeSender implements AgentNoticesContract
{
    public function __construct(
        private Dispatcher $events,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    public function notify(string $agentId, string $text, string $key): bool
    {
        $session = $this->agentSessionResolver->liveOf($agentId)->optional()->resolve()->getOrElse(null);

        if ($session === null) {
            return false;
        }

        $this->events->dispatch(new TurnWorkArrived($agentId, $session->id, "notice:{$key}", $text));

        return true;
    }
}
