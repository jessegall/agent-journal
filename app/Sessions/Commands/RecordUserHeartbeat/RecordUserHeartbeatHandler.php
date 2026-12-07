<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RecordUserHeartbeat;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Access\UserResolver;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordUserHeartbeatHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        // ----------[ Dependencies ]----------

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
