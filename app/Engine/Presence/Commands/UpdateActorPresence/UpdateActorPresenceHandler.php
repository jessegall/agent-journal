<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\UpdateActorPresence;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Presence\Models\ActorPresence;
use Illuminate\Support\Carbon;

#[Handles(UpdateActorPresenceCommand::class)]
final readonly class UpdateActorPresenceHandler extends CommandHandler
{
    /**
     * Records the actor's sign at the current time, creating its presence at its first sign.
     */
    public function handle(UpdateActorPresenceCommand $command, Actor $actor): void
    {
        $now = Carbon::now();
        $presence = ActorPresence::query()->ofActor($command->authenticatedActorId)->option();

        if ($presence->isEmpty()) {
            ActorPresence::create($actor, $now);

            return;
        }

        $presence->get()->sign($now);
    }
}
