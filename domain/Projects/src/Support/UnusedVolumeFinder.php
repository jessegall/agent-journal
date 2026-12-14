<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\UnusedVolumeData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Finds the volumes of this installation that nothing uses now, by comparing them with the journal's storages, their
 * checkouts and their running work: copies that hold work, volumes left after work that can be made again, and volumes the
 * journal does not recognise.
 */
final readonly class UnusedVolumeFinder
{
    public function __construct(private DockerService $docker, private InstallationId $installation) {}

    /**
     * Every unused volume, with why it is unused.
     *
     * @return list<UnusedVolumeData>
     */
    public function find(): array
    {
        $storages = $this->storagesByLocation();
        $unused = [];

        foreach ($this->projectVolumes() as $volume) {
            $storage = Option::fromValue($storages[$volume->name] ?? null);

            foreach (self::unusedOf($volume, $storage) as $data) {
                $unused[] = $data;
            }
        }

        return $unused;
    }

    /**
     * The volume as the inspection writes it down when it is unused, with the project whose copy it is.
     *
     * @param  VolumeInspection  $volume
     * @param  Option<ProjectStorage>  $storage
     * @return Option<UnusedVolumeData>
     */
    private static function unusedOf(VolumeInspection $volume, Option $storage): Option
    {
        foreach (self::faultOf($volume, $storage) as $fault) {
            $copy = $storage->filter(static fn (): bool => $fault->is(VolumeFault::NotCurrent));

            return new Some(UnusedVolumeData::of($volume, $fault, $copy->map(self::projectIdOf(...))));
        }

        return None::create();
    }

    /**
     * Every volume of the installation, without those agents keep their own files in and the one that measures the disk.
     *
     * @return list<VolumeInspection>
     */
    private function projectVolumes(): array
    {
        $scratchNames = ScratchVolume::query()->get()->map($this->scratchNameOf(...))->all();
        $volumes = new Collection($this->docker->volumes($this->installation->value()));

        return $volumes->reject(static fn (VolumeInspection $volume): bool => in_array($volume->name, $scratchNames, true))
            ->reject(static fn (VolumeInspection $volume): bool => $volume->purpose()->is(VolumePurpose::DiskProbe))
            ->values()
            ->all();
    }

    /**
     * The name of the scratch volume in Docker.
     */
    private function scratchNameOf(ScratchVolume $scratch): string
    {
        return $scratch->reservation($this->installation->value())->name();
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
     * Why the volume is unused; none while its storage is in use, is the project's current files or still has work going on.
     *
     * @param  VolumeInspection  $volume
     * @param  Option<ProjectStorage>  $storage
     * @return Option<VolumeFault>
     */
    private static function faultOf(VolumeInspection $volume, Option $storage): Option
    {
        if ($storage->isEmpty()) {
            $fault = $volume->purpose()->isRemakeable() ? VolumeFault::LeftAfterWork : VolumeFault::NotRecorded;

            return new Some($fault);
        }

        $recorded = $storage->get();

        if (! $recorded->isHeldBy($volume)) {
            return new Some(VolumeFault::WrongLabels);
        }

        return self::faultOfRecorded($recorded);
    }

    /**
     * Why a volume the journal recorded is unused: a copy nobody works in holds work, and a volume whose making failed can
     * be made again.
     *
     * @param  ProjectStorage  $storage
     * @return Option<VolumeFault>
     */
    private static function faultOfRecorded(ProjectStorage $storage): Option
    {
        $project = $storage->root;

        $isInUse = $project->hasActiveCheckoutsOn($storage->id) || $project->hasRunningOperationsOn($storage->id);

        if ($isInUse) {
            return None::create();
        }

        if ($storage->isDeletable()) {
            return new Some(VolumeFault::NotCurrent);
        }

        $isUnfinished = $storage->type->is(StorageType::Volume) && $storage->status->isNot(ProjectStorageStatus::Ready);

        if ($isUnfinished) {
            return new Some(VolumeFault::LeftAfterWork);
        }

        return None::create();
    }

    /**
     * The project the storage belongs to.
     */
    private static function projectIdOf(ProjectStorage $storage): string
    {
        return $storage->project_id;
    }
}
