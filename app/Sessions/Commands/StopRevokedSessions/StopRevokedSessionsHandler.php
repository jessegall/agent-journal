<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Agents\AgentStopService;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ProfileRevisionRetirement;

final readonly class StopRevokedSessionsHandler implements CommandHandler
{
    /**
     * The most sessions one revocation stops at once; a later revocation fact stops the rest.
     */
    private const int SESSION_LIMIT = 100;

    public function __construct(private AgentStopService $stops) {}

    public function handle(StopRevokedSessionsCommand $command): int
    {
        if (! ProfileRevisionRetirement::isRetired($command->profileKey, $command->revision)) {
            return 0;
        }

        $sessions = AgentSession::findRunningFromRevision(
            $command->profileKey,
            $command->revision,
            self::SESSION_LIMIT,
        );

        foreach ($sessions as $session) {
            $this->stops->stop($session);
        }

        return count($sessions);
    }
}
