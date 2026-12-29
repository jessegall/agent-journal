<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Docker\ReachableDocker;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;

/**
 * Removes the volume with the temporary files of each agent that did not work for a day. Its next container gets a new
 * one.
 */
final readonly class TemporaryVolumeCleaner
{
    /**
     * The hours the files stay after the last run of the agent, as one that goes on finds them again.
     */
    private const int KEPT_HOURS = 24;

    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
        private IdleAgentWork $idleAgents,
        private ReachableDocker $reachable,
    ) {}

    /**
     * Looks at every such volume. One that fails holds up no other.
     */
    public function __invoke(): void
    {
        $volumesByActor = [];

        foreach ($this->volumes() as $volume) {
            if (! $volume->hasPurpose(VolumePurpose::Temporary->value)) {
                continue;
            }

            foreach ($volume->storageId() as $actorId) {
                $volumesByActor[$actorId][] = $volume;
            }
        }

        if ($volumesByActor === []) {
            return;
        }

        $oldest = CarbonImmutable::now()->subHours(self::KEPT_HOURS);

        $workingIds = DriverRun::query()
            ->forActors(array_keys($volumesByActor))
            ->changedSince($oldest)
            ->distinct()
            ->pluck('actor_id')
            ->all();

        foreach (array_diff(array_keys($volumesByActor), $workingIds) as $actorId) {
            foreach ($volumesByActor[$actorId] as $volume) {
                rescue(fn () => $this->idleAgents->run($actorId, fn () => $this->remove($volume)));
            }
        }
    }

    /**
     * The volumes of this journal; none while Docker cannot be reached.
     *
     * @return array<int, VolumeInspection>
     */
    private function volumes(): array
    {
        $installationId = $this->installation->value();

        return $this->reachable->listed(fn (): array => $this->docker->volumes($installationId));
    }

    /**
     * Removes the volume unless a container still has it.
     */
    private function remove(VolumeInspection $volume): void
    {
        if (! $this->docker->isVolumeInUse($volume->name)) {
            $this->docker->removeVolume(new VolumeRemoval(VolumeInspectionData::fromVolumeInspection($volume)));
        }
    }
}
