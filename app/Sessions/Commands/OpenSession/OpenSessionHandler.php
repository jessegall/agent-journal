<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSession;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\AdvisoryLock;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\StartProfilePin;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Support\Resolver\Attributes\Resolver;
use Closure;
use Generator;

/**
 * Makes the agent's session with its profile's current revision pinned and that revision's policy frozen, under the
 * agent's lock and its start reservation, then opens its stack so the session can act.
 */
#[Atomic]
final readonly class OpenSessionHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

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
        $profile = $this->profile->byKey($agent->profile_key)->one()->resolve();
        $profile->assertHasRevision();
        $revision = $profile->currentRevision;

        $key = $profile->key;
        $revisionRevision = $revision->revision;

        if ($profile->isRevisionRetired($revisionRevision)) {
            throw StartRefused::retiredProfileRevision($key, $revisionRevision);
        }

        $pin = new StartProfilePin($key, $revisionRevision);
        $policy = $revision->start_policy->startPolicyOf($key, $revisionRevision);

        return $this->lockForStart($agent, fn (): AgentSession => $this->opened($agent, $options, $pin, $policy));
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
        StartProfilePin $pin,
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
