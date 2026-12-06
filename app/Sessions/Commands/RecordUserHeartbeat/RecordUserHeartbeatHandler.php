<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RecordUserHeartbeat;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\UserPresenceResolver;
use App\Sessions\Models\UserPresence;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordUserHeartbeatHandler implements CommandHandler
{
    public function __construct(
        private ServerClock $clock,
        #[Resolver]
        private UserPresenceResolver $userPresenceResolver,
    ) {}

    public function handle(RecordUserHeartbeatCommand $command): void
    {
        $now = $this->clock->now();
        $userId = $command->dispatchedBy()->id;
        UserPresence::create($userId, $now);
        $presence = $this->userPresenceResolver->forUser($userId)->locked()->one()->resolve();
        $presence->heartbeatAt($now);
    }
}
