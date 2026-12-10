<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\AgentProfileReader;
use App\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Stops a batch of the running sessions started from a retired profile revision.
 */
final readonly class StopRevokedSessionsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private AgentProfileReader $profiles,

    ) {}

    /**
     * @return Generator<int, RequestAgentSessionDepartureCommand, mixed, int>
     */
    public function handle(StopRevokedSessionsCommand $command): Generator
    {
        if (! $this->profiles->isRevisionRetired($command->profileKey, $command->revision)) {
            return 0;
        }

        $sessions = $this->sessions->revocationBatch($command->profileKey, $command->revision)->resolve();

        foreach ($sessions as $session) {
            yield new RequestAgentSessionDepartureCommand($session->id);
        }

        return $sessions->count();
    }
}
