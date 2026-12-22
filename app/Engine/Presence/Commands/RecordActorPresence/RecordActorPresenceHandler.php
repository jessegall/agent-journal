<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\RecordActorPresence;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models\Actor as ActorRecord;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Presence\Data\SignActorPresenceData;
use App\Engine\Presence\Models\ActorPresence;
use Illuminate\Support\Carbon;

#[Handles(RecordActorPresenceCommand::class)]
final readonly class RecordActorPresenceHandler extends CommandHandler
{
    /**
     * Records the actor's sign at the current time, creating its presence at its first sign.
     */
    public function handle(RecordActorPresenceCommand $command, Actor $actor): void
    {
        $now = Carbon::now();
        // Two first signs at once wait for each other on the actor's row, so only one makes its presence.
        ActorRecord::query()->whereKey($command->actorId)->lockForUpdate()->value('id');
        $presence = ActorPresence::query()->forActor($command->actorId)->option();

        if ($presence->isEmpty()) {
            ActorPresence::create($actor);

            return;
        }

        $presence->get()->sign(SignActorPresenceData::from(['at' => $now]));
    }
}
