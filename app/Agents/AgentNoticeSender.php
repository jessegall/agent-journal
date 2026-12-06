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

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private Dispatcher $events,

    ) {}

    public function notify(string $agentId, string $text, string $key): bool
    {
        $found = $this->session->liveFor($agentId)->optional()->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        $session = $found->get();

        $this->events->dispatch(new TurnWorkArrived($agentId, $session->id, "notice:{$key}", $text));

        return true;
    }
}
