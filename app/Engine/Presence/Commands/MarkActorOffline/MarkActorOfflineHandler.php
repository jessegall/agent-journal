<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\MarkActorOffline;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Presence\Models\ActorPresence;

#[Handles(MarkActorOfflineCommand::class)]
final readonly class MarkActorOfflineHandler extends CommandHandler
{
    /**
     * Takes the actor's presence offline, when it has one.
     *
     * @param  MarkActorOfflineCommand  $command
     * @return Option<ActorPresence>
     */
    public function handle(MarkActorOfflineCommand $command): Option
    {
        $presence = ActorPresence::query()->forActor($command->actorId)->option();

        foreach ($presence as $found) {
            $found->markOffline();
        }

        return $presence;
    }
}
