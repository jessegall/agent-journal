<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Domains\ActorIds;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\ScratchVolumeResolver;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Data\UnusedVolumeData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Support\Collection;

/**
 * Finds the volumes of this installation that nothing uses now, by comparing them with the journal's storages, their
 * checkouts and their running work: copies that hold work, volumes left after work that can be made again, and volumes the
 * journal does not recognise.
 */
final readonly class UnusedVolumeFinder
{
    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
        private ScratchVolumeResolver $scratchVolumes,
        private AgentsApi $agents,
        private ActorNameReader $actorNames,
    ) {}

    /**
     * Every unused volume, with why it is unused.
     *
     * @return list<UnusedVolumeData>
     */
    public function find(): array
    {
        $volumes = $this->docker->volumes($this->installation->value());
        $scratchVolumes = $this->scratchVolumesByName();

        $unused = $this->filesOfDeletedAgents($volumes, $scratchVolumes);

        array_push($unused, ...$this->temporaryFilesOfDeletedAgents($volumes));

        array_push($unused, ...$this->unusedProjectVolumes($volumes, $scratchVolumes));
        array_push($unused, ...$this->volumesOfOtherJournals());
        array_push($unused, ...$this->dockersWithoutFolder());

        return $unused;
    }

    /**
     * The volumes another journal made, which may still use them, or an earlier install of this one.
     *
     * @return list<UnusedVolumeData>
     */
    private function volumesOfOtherJournals(): array
    {
        return array_map(self::ofOtherJournal(...), $this->docker->volumesOfOthers($this->installation->value()));
    }

    /**
     * The volumes with the Docker of a project folder this journal does not know. They carry no label, so another
     * journal may still have that folder.
     *
     * @return list<UnusedVolumeData>
     */
    private function dockersWithoutFolder(): array
    {
        $volumes = $this->docker->volumesNamed(ProjectDockerFolder::NAME_PREFIX);
        $names = array_map(self::dockerVolumeOf(...), $this->storagesByLocation());
        $unknown = array_values(array_filter($volumes, self::isNamedNone(?, $names)));

        return array_map(self::ofOtherJournal(...), $unknown);
    }

    /**
     * The name of the volume with the Docker of the storage's folder.
     */
    private static function dockerVolumeOf(ProjectStorage $storage): string
    {
        return ProjectDockerFolder::volumeNameOf($storage->id, $storage->generation);
    }

    /**
     * The volume as one that another journal made, or an earlier install of this one.
     */
    private static function ofOtherJournal(VolumeInspection $volume): UnusedVolumeData
    {
        return UnusedVolumeData::of($volume, VolumeFault::OtherJournal, None::create());
    }

    /**
     * The volumes no project uses, without the own and temporary folders of agents and the one that measures the disk.
     *
     * @param  list<VolumeInspection>  $volumes
     * @param  array<string, ScratchVolume>  $scratchVolumes
     * @return list<UnusedVolumeData>
     */
    private function unusedProjectVolumes(array $volumes, array $scratchVolumes): array
    {
        $storages = $this->storagesByLocation();
        $storageIds = array_column($storages, 'id');
        $unused = [];

        foreach ($volumes as $volume) {
            $isForProject = ! isset($scratchVolumes[$volume->name])
                && ! $volume->hasPurpose(VolumePurpose::Temporary->value)
                && ! $volume->hasPurpose(VolumePurpose::DiskProbe->value)
                && ! self::holdsCleanCopiesOf($storageIds, $volume);

            if (! $isForProject) {
                continue;
            }

            $storage = Option::fromValue($storages[$volume->name] ?? null);

            array_push($unused, ...self::unusedOf($volume, $storage));
        }

        return $unused;
    }

    /**
     * Whether the volume holds clean copies of one of the storages, which the next worktrees get their files from.
     *
     * @param  list<string>  $storageIds
     * @param  VolumeInspection  $volume
     * @return bool
     */
    private static function holdsCleanCopiesOf(array $storageIds, VolumeInspection $volume): bool
    {
        return $volume->hasPurpose(StoragePurpose::CleanCopies->value)
            && $volume->storageId()->filter(in_array(?, $storageIds, true))->isDefined();
    }

    /**
     * The volume as the inspection writes it down when it is unused, with the project whose files it was made for.
     *
     * @param  VolumeInspection  $volume
     * @param  Option<ProjectStorage>  $storage
     * @return Option<UnusedVolumeData>
     */
    private static function unusedOf(VolumeInspection $volume, Option $storage = new None()): Option
    {
        foreach (self::faultOf($volume, $storage) as $fault) {
            return new Some(UnusedVolumeData::of($volume, $fault, $storage->map(self::projectIdOf(...))));
        }

        return None::create();
    }

    /**
     * The own folders of the agents that are deleted, each with the name the agent had.
     *
     * @param  list<VolumeInspection>  $volumes
     * @param  array<string, ScratchVolume>  $scratchVolumes
     * @return list<UnusedVolumeData>
     */
    private function filesOfDeletedAgents(array $volumes, array $scratchVolumes): array
    {
        $actorIds = array_column($scratchVolumes, 'actor_id');
        $agentIds = $this->agents->findMany(AgentFilters::forActors($actorIds), new ActorIds());
        $files = [];

        $left = new Collection($scratchVolumes)->whereNotIn('actor_id', $agentIds)->all();

        foreach ($volumes as $volume) {
            foreach (Option::fromArraysValue($left, $volume->name) as $scratch) {
                $name = $this->actorNames->nameOrGone($scratch->actor_id);

                $files[] = UnusedVolumeData::ofDeletedAgent($volume, $scratch->id, $name);
            }
        }

        return $files;
    }

    /**
     * The temporary folders of the agents that are deleted, which nobody needs any more.
     *
     * @param  list<VolumeInspection>  $volumes
     * @return list<UnusedVolumeData>
     */
    private function temporaryFilesOfDeletedAgents(array $volumes): array
    {
        $volumesByActor = [];

        foreach ($volumes as $volume) {
            if (! $volume->hasPurpose(VolumePurpose::Temporary->value)) {
                continue;
            }

            foreach ($volume->storageId() as $actorId) {
                $volumesByActor[$actorId] = $volume;
            }
        }

        $filters = AgentFilters::forActors(array_keys($volumesByActor));
        $agentIds = $this->agents->findMany($filters, new ActorIds());
        $left = array_diff_key($volumesByActor, array_flip($agentIds));

        return array_values(array_map(self::leftAfterWork(...), $left));
    }

    /**
     * The volume as one that stayed after the work of its agent.
     */
    private static function leftAfterWork(VolumeInspection $volume): UnusedVolumeData
    {
        return UnusedVolumeData::of($volume, VolumeFault::LeftAfterWork, None::create());
    }

    /**
     * The own folder of every agent, by the name of its volume in Docker.
     *
     * @return array<string, ScratchVolume>
     */
    private function scratchVolumesByName(): array
    {
        $volumes = [];

        foreach (ScratchVolume::query()->inPartsById() as $scratch) {
            $volumes[$this->scratchVolumes->reservationOf($scratch->asResource())->name()] = $scratch;
        }

        return $volumes;
    }

    /**
     * Every storage the journal wrote down, by where it is.
     *
     * @return array<string, ProjectStorage>
     */
    private function storagesByLocation(): array
    {
        $storages = [];

        foreach (Project::query()->with('storages')->inPartsById() as $project) {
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
    private static function faultOf(VolumeInspection $volume, Option $storage = new None()): Option
    {
        if ($storage->isEmpty()) {
            $isLeftAfterWork = $volume->hasPurpose(StoragePurpose::RestoreTest->value)
                || $volume->hasPurpose(StoragePurpose::CleanCopies->value);

            $fault = $isLeftAfterWork ? VolumeFault::LeftAfterWork : VolumeFault::NotRecorded;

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

        $isInUse = $storage->hasActiveCheckouts() || $storage->hasRunningOperations();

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

    /**
     * Whether the volume has none of the names.
     *
     * @param  VolumeInspection  $volume
     * @param  array<array-key, string>  $names
     * @return bool
     */
    private static function isNamedNone(VolumeInspection $volume, array $names): bool
    {
        return ! in_array($volume->name, $names, strict: true);
    }
}
