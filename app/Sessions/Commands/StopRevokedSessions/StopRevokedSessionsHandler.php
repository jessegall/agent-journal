<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Resolvers\Profiles\ProfileResolver;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class StopRevokedSessionsHandler implements CommandHandler
{
    /**
     * The most sessions one revocation stops at once; a later revocation fact stops the rest.
     */
    private const int SESSION_LIMIT = 100;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,


    ) {}

    public function handle(StopRevokedSessionsCommand $command): int
    {
        if (! ProfileResolver::byKey($command->profileKey)->one()->resolve()->isRevisionRetired($command->revision)) {
            return 0;
        }

        $running = $this->session->runningFromRevision(
            $command->profileKey,
            $command->revision,
            self::SESSION_LIMIT,
        );

        $sessions = [...$running->many()->resolve()];

        foreach ($sessions as $session) {
            $session->requestDeparture(CarbonImmutable::now());
        }

        return count($sessions);
    }
}
