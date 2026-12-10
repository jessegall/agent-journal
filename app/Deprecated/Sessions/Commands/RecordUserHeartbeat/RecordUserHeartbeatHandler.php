<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\RecordUserHeartbeat;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use App\Deprecated\Sessions\Commands\RecordUserHeartbeat\RecordUserHeartbeatCommand;

/**
 * @deprecated
 */
final readonly class RecordUserHeartbeatHandler implements CommandHandler
{
    public function __construct(
        private ServerClock $clock,
    ) {}

    public function handle(RecordUserHeartbeatCommand $command): void
    {
        $now = $this->clock->now();

        $userId = $command->actor()->id;

        $user = UserResolver::one($userId)->locked()->resolve();

        if (! $user->hasUserPresence()) {
            $user->createUserPresence($now);
        }

        $user->getUserPresence()->heartbeatAt($now);
    }
}
