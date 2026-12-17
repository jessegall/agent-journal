<?php

declare(strict_types=1);

namespace App\Engine\Presence\Commands\UpdateStaleActorPresences;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

#[Handles(UpdateStaleActorPresencesCommand::class)]
final readonly class UpdateStaleActorPresencesHandler extends CommandHandler
{
    public function __construct(private ProgramLauncher $launcher, private ShellSegmentCache $segments) {}

    /**
     * Takes offline each online actor whose last sign is older than the command's minutes; an agent that works in its
     * container and still runs a command there stays online, since its container stops once it is offline.
     */
    public function handle(UpdateStaleActorPresencesCommand $command): void
    {
        $since = Carbon::now()->subMinutes($command->offlineAfterMinutes);
        $stale = ActorPresence::query()->onlineWithoutSignSince($since)->get();
        $staleActorIds = $stale->map(self::actorIdOf(...))->values()->all();
        $containerActorIds = self::containerActorIdsAmong($staleActorIds);

        foreach ($stale as $presence) {
            $isInContainer = in_array($presence->actor_id, $containerActorIds, true);
            $isWorking = $isInContainer && $this->isRunningCommand($presence->actor_id);

            if (! $isWorking) {
                $presence->markOffline();
            }
        }
    }

    /**
     * The actors among these whose newest run works in the agent's container, as its driver says; a command it started
     * there may outlive that run.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private static function containerActorIdsAmong(array $actorIds): array
    {
        $runs = DriverRun::query()->ofActors($actorIds)->newestFirst()->get()->unique('actor_id');
        $inContainer = $runs->filter(static fn (DriverRun $run): bool => $run->driver::worksInAgentContainer());

        return array_values(array_unique($inContainer->pluck('actor_id')->all()));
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

    /**
     * The actor the presence is of.
     */
    private static function actorIdOf(ActorPresence $presence): string
    {
        return $presence->actor_id;
    }
}
