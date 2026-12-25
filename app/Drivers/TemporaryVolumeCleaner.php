<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Enums\VolumePurpose;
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
    ) {}

    /**
     * Looks at every such volume. One that fails holds up no other.
     */
    public function __invoke(): void
    {
        foreach ($this->docker->volumes($this->installation->value()) as $volume) {
            if (! $volume->hasPurpose(VolumePurpose::Temporary->value)) {
                continue;
            }

            foreach ($volume->storageId()->filter(self::isLeft(...)) as $actorId) {
                rescue(fn () => $this->idleAgents->run($actorId, fn () => $this->remove($volume)));
            }
        }
    }

    /**
     * Whether no run of the agent changed for that long.
     */
    private static function isLeft(string $actorId): bool
    {
        $oldest = CarbonImmutable::now()->subHours(self::KEPT_HOURS);

        return DriverRun::query()->forActors([$actorId])->changedSince($oldest)->doesntExist();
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
