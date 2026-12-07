<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\AgentNoticeSender as AgentNoticesContract;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Events\TurnWorkArrived;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\Option;

/**
 * Hands a journal notice to the agent as a run of its live session, so the agent reads it at once; an agent with no
 * session gets none.
 */
final readonly class AgentNoticeSender implements AgentNoticesContract
{
    public function __construct(

        private Dispatcher $events,

    ) {}

    public function notify(string $agentId, string $text, string $key): bool
    {
        $found = AgentResolver::option($agentId)->resolve()->flatMap(self::liveSessionOf(...));

        if ($found->isEmpty()) {
            return false;
        }

        $session = $found->get();

        $this->events->dispatch(new TurnWorkArrived($agentId, $session->id, "notice:{$key}", $text));

        return true;
    }

    /**
     * @return Option<AgentSession>
     */
    private static function liveSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession);
    }
}
