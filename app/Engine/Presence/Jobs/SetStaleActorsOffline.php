<?php

declare(strict_types=1);

namespace App\Engine\Presence\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Support\Carbon;

/**
 * Takes offline, once a minute, every actor whose last sign is older than the setting's minutes.
 */
final readonly class SetStaleActorsOffline
{
    /**
     * The setting for how many minutes an actor stays online after its last sign.
     */
    public const string OFFLINE_AFTER_MINUTES = 'presence.offline_after_minutes';

    public const int OFFLINE_AFTER_MINUTES_DEFAULT = 15;

    public function __construct(
        private CommandBus $commands,
        private Settings $settings,
        private DriverLauncher $launcher,
        private ShellSegmentCache $segments,
    ) {}

    /**
     * Takes the stale actors offline.
     */
    public function __invoke(): void
    {
        $offlineAfterMinutes = $this->settings->numberOf(self::OFFLINE_AFTER_MINUTES);

        $since = Carbon::now()->subMinutes($offlineAfterMinutes);

        $staleActorIds = ActorPresence::query()->onlineWithoutSignSince($since)
            ->textsOf('actor_id');

        $inContainers = DriverRun::query()->newestOfActors($staleActorIds)->inPartsById()
            ->filter(static fn (DriverRun $run): bool => $run->worksInAgentContainer())
            ->map(static fn (DriverRun $run): string => $run->actor_id)
            ->values()->all();

        $working = array_values(array_filter($inContainers, $this->isRunningCommand(...)));

        $this->commands->dispatch(new UpdateStaleActorPresencesCommand($offlineAfterMinutes, $working));
    }

    /**
     * Whether the agent's container runs a command it started since the container started.
     */
    private function isRunningCommand(string $actorId): bool
    {
        return $this->launcher->agentContainerStartedAt($actorId)->map(
            $this->segments->hasRunningSegmentSince($actorId, ?),
        )->getOrElse(false);
    }
}
