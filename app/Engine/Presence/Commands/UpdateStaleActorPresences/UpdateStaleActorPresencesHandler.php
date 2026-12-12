<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\UpdateStaleActorPresences;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

#[Handles(UpdateStaleActorPresencesCommand::class)]
final readonly class UpdateStaleActorPresencesHandler extends CommandHandler
{
    public function __construct(private ProgramLauncher $launcher, private ShellSegmentCache $segments) {}

    /**
     * Takes offline each online actor whose last sign is older than the command's minutes; an agent that still runs a
     * command stays online, since its container stops once it is offline.
     */
    public function handle(UpdateStaleActorPresencesCommand $command): void
    {
        $since = Carbon::now()->subMinutes($command->offlineAfterMinutes);

        foreach (ActorPresence::query()->onlineWithoutSignSince($since)->get() as $presence) {
            if (! $this->isRunningCommand($presence->actor_id)) {
                $presence->markOffline();
            }
        }
    }

    /**
     * Whether a command still runs in the container the actor's turns run in.
     */
    private function isRunningCommand(string $actorId): bool
    {
        return $this->launcher->agentContainerStartedAt($actorId)->map(
            fn (CarbonImmutable $at): bool => $this->segments->hasRunningSegmentSince($actorId, $at),
        )->getOrElse(false);
    }
}
