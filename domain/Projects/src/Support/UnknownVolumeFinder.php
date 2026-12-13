<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\UnknownVolumeData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

/**
 * Finds the volumes of this installation that no storage names, or whose labels are not the ones their storage was made with.
 */
final readonly class UnknownVolumeFinder
{
    public function __construct(private DockerService $docker, private InstallationId $installation) {}

    /**
     * Every volume that needs a look.
     *
     * @return list<UnknownVolumeData>
     */
    public function find(): array
    {
        $storages = $this->storagesByLocation();
        $unknown = [];

        foreach ($this->docker->volumes($this->installation->value()) as $volume) {
            $fault = self::faultOf($volume, $storages[$volume->name] ?? null);

            if ($fault !== null) {
                $unknown[] = UnknownVolumeData::from([
                    'name' => $volume->name,
                    'fault' => $fault,
                    'madeAt' => $volume->createdAt,
                ]);
            }
        }

        return $unknown;
    }

    /**
     * Every storage the journal wrote down, by where it is.
     *
     * @return array<string, ProjectStorage>
     */
    private function storagesByLocation(): array
    {
        $storages = [];

        foreach (Project::query()->get()->load('storages') as $project) {
            foreach ($project->storages as $storage) {
                $storages[$storage->location] = $storage;
            }
        }

        return $storages;
    }

    /**
     * Why the volume needs a look; null when its storage is the one it was made for.
     */
    private static function faultOf(VolumeInspection $volume, ProjectStorage|null $storage = null): VolumeFault|null
    {
        if ($storage === null) {
            return VolumeFault::NotRecorded;
        }

        if ($storage->isHeldBy($volume)) {
            return null;
        }

        return VolumeFault::WrongLabels;
    }
}
