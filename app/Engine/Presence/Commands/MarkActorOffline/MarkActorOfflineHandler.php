<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\MarkActorOffline;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Records\Exceptions\RecordMissing;

#[Handles(MarkActorOfflineCommand::class)]
final readonly class MarkActorOfflineHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * Takes the actor's presence offline, when it has one; refused for an id of nobody.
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

        if ($presence->isEmpty()) {
            $this->actors->findActor($command->actorId)->getOrThrow(RecordMissing::of(Actor::class));
        }

        return $presence;
    }
}
