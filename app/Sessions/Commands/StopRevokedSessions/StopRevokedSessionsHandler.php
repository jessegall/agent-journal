<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Agents\AgentStopService;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class StopRevokedSessionsHandler implements CommandHandler
{
    /**
     * The most sessions one revocation stops at once; a later revocation fact stops the rest.
     */
    private const int SESSION_LIMIT = 100;

    public function __construct(
        private AgentStopService $stops,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private ProfileRevisionRetirementResolver $profileRevisionRetirementResolver,
    ) {}

    public function handle(StopRevokedSessionsCommand $command): int
    {
        if (! $this->profileRevisionRetirementResolver->isRetired($command->profileKey, $command->revision)->resolve()) {
            return 0;
        }

        $running = $this->agentSessionResolver->runningFromRevision(
            $command->profileKey,
            $command->revision,
            self::SESSION_LIMIT,
        );

        $sessions = array_values($running->many()->resolve()->all());

        foreach ($sessions as $session) {
            $this->stops->stop($session);
        }

        return count($sessions);
    }
}
