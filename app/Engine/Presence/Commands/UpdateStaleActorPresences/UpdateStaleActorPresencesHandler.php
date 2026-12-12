<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\UpdateStaleActorPresences;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Presence\Models\ActorPresence;
use Illuminate\Support\Carbon;

#[Handles(UpdateStaleActorPresencesCommand::class)]
final readonly class UpdateStaleActorPresencesHandler extends CommandHandler
{
    /**
     * Takes offline each online actor whose last sign is older than the command's minutes.
     */
    public function handle(UpdateStaleActorPresencesCommand $command): void
    {
        $since = Carbon::now()->subMinutes($command->offlineAfterMinutes);

        foreach (ActorPresence::query()->onlineWithoutSignSince($since)->get() as $presence) {
            $presence->markOffline();
        }
    }
}
