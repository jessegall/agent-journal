<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Bus\AdvisoryLock;
use App\Exceptions\AgentBusy;
use App\Exceptions\StartRefused;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentSession;
use App\Sessions\Contracts\BuiltInStartProfiles;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Support\Lifecycle\AgentLocks;
use App\Values\SelectedDriver;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Starts and ends agent sessions. A start takes the agent's exclusive start reservation before its shared lifecycle
 * lock so another start waits without locking the agent row.
 */
final readonly class AgentSessions
{
    public function __construct(
        private AgentLocks $lifecycle,
        private BuiltInStartProfiles $builtInProfiles,
        private AdvisoryLock $lock,
    ) {}

    /**
     * Holds the start reservation, then the shared lifecycle lock, until the transaction ends.
     * The lifecycle lock refuses a retired agent and makes retirement wait for the start.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws StartRefused
     */
    public function lockForStart(Agent $agent, Closure $work): mixed
    {
        return $this->lock->lock("agent-start:{$agent->id}", function () use ($agent, $work): mixed {
            try {
                $this->lifecycle->lockShared($agent->id);
            } catch (AgentNotAvailable $retired) {
                throw StartRefused::forRetiredAgent($agent->id, $retired);
            }

            if (AgentProjectChange::findOpenOf($agent->id) !== null) {
                throw StartRefused::projectChanging($agent->name);
            }

            return $work();
        });
    }

    public function holdChangeLock(string $agentId): void
    {
        $this->lock->lock("agent-change:{$agentId}", static fn () => null);
    }

    /**
     * Reserves the agent's next start and refuses it when the agent already runs a session.
     *
     * @throws StartRefused
     * @throws AgentBusy
     */
    public function reserveStart(Agent $agent): void
    {
        $isRunning = $this->lockForStart($agent, fn () => AgentSession::query()->runningFor($agent->id)->exists());

        if ($isRunning) {
            throw AgentBusy::forAgent($agent->id);
        }
    }

    /**
     * @throws StartRefused
     */
    public function start(
        Agent $agent,
        SelectedDriver $selection,
        string $requestId,
        AgentSession|null $parent = null,
    ): AgentSession {
        return $this->lockForStart($agent, function () use ($agent, $parent, $selection, $requestId): AgentSession {
            $session = new AgentSession();
            $session->startFor($agent, $parent, $this->pinned($agent, $selection), $requestId);
            $agent->adoptRuntime($session);

            return $session;
        });
    }

    /**
     * The selection with its profile pin; a selection that names no profile is pinned to the agent's own profile.
     */
    private function pinned(Agent $agent, SelectedDriver $selection): SelectedDriver
    {
        return $this->builtInProfiles->pin($selection, $agent->profile_key);
    }

    public function end(AgentSession $session): void
    {
        $session->endAt(CarbonImmutable::now());
    }
}
