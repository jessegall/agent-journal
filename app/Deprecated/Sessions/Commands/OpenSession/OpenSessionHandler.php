<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\OpenSession;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\AdvisoryLock;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Data\ProfileSnapshot;
use App\Deprecated\Sessions\Data\ProfileStartPolicy;
use App\Deprecated\Sessions\Dtos\SessionOptions;
use App\Deprecated\Sessions\Dtos\StartPolicy;
use App\Deprecated\Sessions\Exceptions\AgentNotAvailable;
use App\Deprecated\Sessions\Exceptions\ProfileRetired;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Sessions\Support\StartProfilePin;
use Closure;
use Generator;
use App\Deprecated\Sessions\Commands\OpenSession\OpenSessionCommand;

/**
 * Makes the agent's session with its profile's current revision pinned and that revision's policy frozen, under the
 * agent's lock and its start reservation, then opens its stack so the session can act.
 *
 * @deprecated
 */
#[Atomic]
final readonly class OpenSessionHandler implements CommandHandler
{
    public function __construct(

        private AgentProfileReader $profiles,
        private AdvisoryLock $lock,

    ) {}

    /**
     * Opens a session of the agent on the driver and account and makes it the agent's current one; a revision that
     * was retired starts nothing.
     *
     * @return Generator<int, OpenSessionStackCommand, mixed, AgentSession>
     *
     * @throws StartRefused
     */
    public function handle(OpenSessionCommand $command): Generator
    {
        $agent = AgentResolver::one($command->agentId)->resolve();

        $reserved = $this->reserve($agent, $command->options);

        yield new OpenSessionStackCommand($reserved->id);

        return AgentSessionResolver::one($reserved->id)->resolve();
    }

    /**
     * Opens the session with its frozen policy before its stack becomes available.
     */
    private function reserve(Agent $agent, SessionOptions $options): AgentSession
    {
        $key = $agent->profile_key;

        if ($key === null) {
            $policy = ProfileStartPolicy::defaults()->startPolicyOf();

            return $this->lockForStart($agent, fn (): AgentSession => $this->opened($agent, $options, null, $policy));
        }

        $profile = $this->profileForStart($key);
        $revision = $profile->revision;

        if ($this->profiles->isRevisionRetired($key, $revision)) {
            throw StartRefused::retiredStartRevision($key, $revision);
        }

        $pin = new StartProfilePin($key, $revision);
        $policy = $profile->start->startPolicyOf($key, $revision);

        return $this->lockForStart($agent, fn (): AgentSession => $this->opened($agent, $options, $pin, $policy));
    }

    private function profileForStart(StartProfileKey $key): ProfileSnapshot
    {
        try {
            return $this->profiles->snapshotFor($key);
        } catch (ProfileRetired $retired) {
            throw StartRefused::forRetiredProfile($retired);
        }
    }

    /**
     * Holds the lifecycle lock and the start reservation until the transaction ends.
     * The lifecycle lock refuses a retired agent and makes retirement wait for the start.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function lockForStart(Agent $agent, Closure $work): mixed
    {
        $id = $agent->id;

        try {
            AgentResolver::one($id)->locked()->resolve()->assertNotRetired();
        } catch (AgentNotAvailable $retired) {
            throw StartRefused::forRetiredAgent($id, $retired);
        }

        return $this->lock->lock("agent-start:{$id}", $work);
    }

    /**
     * Opens the session with its policy and the projects it works in, and makes it the agent's current one.
     */
    private function opened(
        Agent $agent,
        SessionOptions $options,
        StartProfilePin|null $pin,
        StartPolicy $policy,
    ): AgentSession {
        $session = $agent->createAgentSession($options, $pin);
        $session->createSessionPolicy($policy);

        foreach ($agent->desiredWorkspaces() as $index => $workspace) {
            $session->createSessionProject($workspace, $index === 0);
        }

        $agent->adoptRuntime($session);

        return $session;
    }
}
