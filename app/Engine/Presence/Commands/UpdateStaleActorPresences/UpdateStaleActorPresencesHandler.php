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
     * Puts offline the actors that are still without a sign, read again under lock, so a sign that came after the look
     * keeps its actor online; those still at work stay.
     */
    public function handle(UpdateStaleActorPresencesCommand $command): void
    {
        $since = Carbon::now()->subMinutes($command->offlineAfterMinutes);

        $stale = ActorPresence::query()->onlineWithoutSignSince($since)
            ->whereNotIn('actor_id', $command->workingActorIds)
            ->lockForUpdate()
            ->get();

        foreach ($stale as $presence) {
            $presence->markOffline();
        }
    }
}
