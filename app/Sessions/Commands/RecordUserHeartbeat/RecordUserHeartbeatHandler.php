<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RecordUserHeartbeat;

use App\Resolvers\Access\UserResolver;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\UserPresence;
use App\Support\Resolver\Attributes\Resolver;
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
        UserPresence::create($userId, $now);
        $presence = UserResolver::locking()->one($userId)->resolve()->presence()->firstOrFail();
        $presence->heartbeatAt($now);
    }
}
