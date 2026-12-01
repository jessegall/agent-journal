<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\AgentNotices as AgentNoticesContract;
use App\Agents\Jobs\SessionRun;
use App\Models\Agents\AgentSession;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Hands a journal notice to the agent as a run of its live session, so the agent reads it at once; an agent with no
 * session gets none.
 */
final readonly class AgentNotices implements AgentNoticesContract
{
    public function __construct(private Dispatcher $jobs) {}

    public function notify(string $agentId, string $text, string $key): bool
    {
        if (AgentSession::findLiveOf($agentId) === null) {
            return false;
        }

        $this->jobs->dispatch(new SessionRun($agentId, $text));

        return true;
    }
}
