<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DiskSpaceReader;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\ContainerExtension;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Options\Option;
use App\Engine\Projects;
use App\Engine\Projects\Contracts\ScratchVolumeResolver;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Projects\Dto\WorkingFolder;
use Carbon\CarbonImmutable;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Commands\NoteProjectDockerActor\NoteProjectDockerActorCommand;
use Domain\Projects\Commands\RefuseProjectDocker\RefuseProjectDockerCommand;
use Domain\Projects\Commands\ReleaseProjectDocker\ReleaseProjectDockerCommand;
use Domain\Projects\Contracts\DockerAccess;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Data\NoteProjectDockerActorData;
use Domain\Projects\Data\ReleaseProjectDockerData;
use Domain\Projects\Dto\DockerWriter;
use Domain\Projects\Enums\LinkKeyCheck;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Resources\FolderDockerResource;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Filesystem\Filesystem;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Finds the folder an eligible writer reaches its project's Docker through, starts that Docker once the writer uses it,
 * records who holds it, and lets it go.
 */
final readonly class ProjectDockerRunner implements ContainerExtension
{
    /**
     * How long a held daemon stays without use before it stops.
     */
    private const int QUIET_MINUTES = 15;

    /**
     * How many held daemons one round looks at.
     */
    private const int IDLE_LIMIT = 50;

    /**
     * Where the last store of a full page is kept, for the next round to go on after it.
     */
    private const string IDLE_CURSOR = 'projects.idle-docker-after';

    /**
     * Where an agent's container has the folder of its project's Docker socket.
     */
    private const string SOCKET_FOLDER = '/run/project-docker';

    /**
     * The group a project's rootless Docker gives its socket, which the agent joins to reach it.
     */
    private const string SOCKET_GROUP = '1000';

    /**
     * The socket folder is open to the user of the project's Docker, who makes the socket in it.
     */
    private const int SOCKET_FOLDER_MODE = 0777;

    public function __construct(
        private Journal $journal,
        private CommandBus $commands,
        private ProjectDockerDaemonLauncher $daemons,
        private LinkKeyFinder $keys,
        private OngoingWorkReader $work,
        private WorkingFolderReader $workingFolders,
        private DiskSpaceReader $disks,
        private ScratchVolumeResolver $scratch,
        private DockerStartNotes $notes,
        private Filesystem $files,
        private Repository $cache,
        private LoggerInterface $log,
        #[Config('projects.docker_root')]
        private string $root,
    ) {}

    /**
     * The container with the socket of its project's own Docker, for an eligible writer of a project that allows it.
     */
    #[Override]
    public function extend(ContainerStart $container, DriverProcessOptions $start): ContainerStart
    {
        foreach ($this->folderFor($start) as $folder) {
            $this->files->ensureDirectoryExists($folder);

            $this->files->chmod($folder, self::SOCKET_FOLDER_MODE);

            return $container->withMount(Mount::readOnly($folder, self::SOCKET_FOLDER))
                ->withGroup(self::SOCKET_GROUP)
                ->withEnvironmentEntry('TESTCONTAINERS_HOST_OVERRIDE', '127.0.0.1')
                ->withEnvironmentEntry('TESTCONTAINERS_DOCKER_SOCKET_OVERRIDE', '/var/run/docker.sock');
        }

        $this->logKeptAway($start->actorId);

        return $container;
    }

    /**
     * Notes that an agent that may use Docker starts without it in a project that allows it, with the status of its copy.
     */
    private function logKeptAway(string $actorId): void
    {
        foreach (ProjectCheckout::query()->activeOf($actorId)->option() as $checkout) {
            if (! $checkout->project->is_docker_allowed || $this->isKeptAway($checkout)) {
                return;
            }

            $this->log->info('An agent started without Docker.', [
                'actor' => $actorId,
                'checkoutStatus' => $checkout->status->value,
            ]);
        }
    }

    /**
     * Whether the checkout only reads, or no domain lets its agent use Docker.
     */
    private function isKeptAway(ProjectCheckout $checkout): bool
    {
        return $checkout->isReadOnly() || ! $this->isAllowed($checkout->actor_id);
    }

    /**
     * The folder the agent reaches its project's Docker through; none when the start is not an eligible writer of a
     * project that allows Docker.
     *
     * @param  DriverProcessOptions  $start
     * @return Option<string>
     */
    public function folderFor(DriverProcessOptions $start): Option
    {
        return $this->eligibleCheckout($start->actorId)->map($this->socketFolderOf(...));
    }

    /**
     * Has the first Docker command in the container of an eligible writer start the folder's Docker, when it does not
     * serve that container already. A Docker that serves another one and that this container reaches stops, whatever its
     * agent may do now.
     */
    #[Override]
    public function prepareTurn(DriverProcessOptions $start, string $containerId): void
    {
        foreach (ProjectCheckout::query()->activeOf($start->actorId)->option() as $checkout) {
            if (! $checkout->project->is_docker_allowed) {
                $this->daemons->refuseIn($containerId, 'off');

                return;
            }

            if ($this->usesDocker($checkout)) {
                $this->openDoor($checkout, $start, $containerId);

                return;
            }

            $this->daemons->stopWhenReachedBy($this->folderOf($checkout), $containerId);

            if (! $this->isAllowed($checkout->actor_id)) {
                $this->daemons->refuseIn($containerId, 'profile');
            }
        }
    }

    /**
     * Has the first Docker command in the writer's container start the folder's Docker with the token of its run.
     */
    private function openDoor(ProjectCheckout $checkout, DriverProcessOptions $start, string $containerId): void
    {
        foreach ($start->environment->valueOf(DriverStartOptions::TOKEN_VARIABLE) as $token) {
            $this->daemons->startOnFirstUse($this->folderOf($checkout), $containerId, $token);
        }
    }

    /**
     * Starts the Docker of the folder the actor works in for its container, by the name that container has for itself.
     * A folder that holds a journal link key its Docker could reach gets none, and its store says why.
     */
    public function startFor(Actor $actor, string $container): void
    {
        $actorId = $actor->actorId();

        foreach ($this->eligibleCheckout($actorId) as $checkout) {
            foreach ($this->daemons->writerOf($actorId, $container) as $containerId) {
                foreach ($this->workingFolders->readableFolderOf($actor) as $folder) {
                    $this->startIn($folder, $checkout, new DockerWriter($containerId, $actorId));
                }
            }
        }
    }

    /**
     * Records the writer as the live one of the folder and starts the folder's Docker, unless the folder holds a link
     * key. The agent's scratch folder comes along only while no other actor ever used the folder's Docker.
     */
    private function startIn(WorkingFolder $folder, ProjectCheckout $checkout, DockerWriter $writer): void
    {
        $docker = $this->folderOf($checkout);
        $isOnlyActor = $this->noteActor($checkout, $writer);

        $scratch = $isOnlyActor ? [$this->scratchFolderOf($checkout)] : [];
        $folders = [$folder, ...$scratch];

        if (! $this->isFreeOfKeys($checkout, $folders)) {
            return;
        }

        $this->notes->starts($checkout->project_id);

        try {
            if (! $isOnlyActor) {
                $this->daemons->stopWhenMounting($docker, Projects\WorkingFolderReader::SCRATCH_FOLDER);
            }

            $this->commands->dispatch(new GrantProjectDockerCommand(
                $checkout->project_id,
                $checkout->storage_id,
                $writer->containerId,
                $writer->actorId,
            ));

            $mounts = array_merge(...array_column($folders, 'mounts'));

            $this->daemons->start($docker, $writer->containerId, $mounts);

            $isStillOnlyActor = $this->noteActor($checkout, $writer);

            if ($isOnlyActor && ! $isStillOnlyActor) {
                $this->daemons->stop($docker);

                $this->notes->failed($checkout->project_id, __('projects.docker.reached'));

                return;
            }
        } catch (Throwable $failure) {
            $this->notes->failed($checkout->project_id, $failure->getMessage());

            if ($isOnlyActor) {
                $this->daemons->stop($docker);
            }

            throw $failure;
        }

        $this->notes->started($checkout->project_id);
    }

    /**
     * Notes that the writer's actor uses the folder's Docker, and whether another one's container reaches it now; gives
     * whether no other actor ever did either.
     */
    private function noteActor(ProjectCheckout $checkout, DockerWriter $writer): bool
    {
        $isReachedByOthers = $this->daemons->isReachedBesides($this->folderOf($checkout), $writer->actorId);
        $hasEarlierData = $this->hasDataWithoutStore($checkout);

        return $this->commands->dispatch(new NoteProjectDockerActorCommand(
            $checkout->project_id,
            $checkout->storage_id,
            NoteProjectDockerActorData::new($writer->actorId, $isReachedByOthers, $hasEarlierData),
        ));
    }

    /**
     * Whether the folder's Docker holds data while no store is kept for it; Docker is asked only without a store.
     */
    private function hasDataWithoutStore(ProjectCheckout $checkout): bool
    {
        $stores = $checkout->project->dockerStoreOf($checkout->storage_id, $checkout->storage->generation);

        return $stores->doesntExist() && $this->daemons->hasData($this->folderOf($checkout));
    }

    /**
     * Whether every folder was looked through and holds no link key; otherwise the note says why, and a key refuses the
     * store.
     *
     * @param  ProjectCheckout  $checkout
     * @param  list<WorkingFolder>  $folders
     * @return bool
     */
    private function isFreeOfKeys(ProjectCheckout $checkout, array $folders): bool
    {
        $checks = array_map($this->keys->check(...), $folders);

        if (array_any($checks, static fn (LinkKeyCheck $check): bool => $check->is(LinkKeyCheck::Found))) {
            $this->notes->failed($checkout->project_id, __('projects.docker.refused'));

            $this->commands->dispatch(new RefuseProjectDockerCommand($checkout->project_id, $checkout->storage_id));

            return false;
        }

        if (array_any($checks, static fn (LinkKeyCheck $check): bool => $check->is(LinkKeyCheck::Unfinished))) {
            $this->notes->failed($checkout->project_id, __('projects.docker.unchecked'));

            return false;
        }

        return true;
    }

    /**
     * The scratch folder of the checkout's agent at the path its container has it.
     */
    private function scratchFolderOf(ProjectCheckout $checkout): WorkingFolder
    {
        $path = Projects\WorkingFolderReader::SCRATCH_FOLDER;
        $mount = Mount::writable($this->scratch->volumeOf($checkout->actor_id), $path);

        return new WorkingFolder($path, [$mount]);
    }

    /**
     * Lets go of the folder the container held before it is removed, also while a command cleans up after its agent.
     */
    #[Override]
    public function beforeRemoval(string $containerId): void
    {
        $held = FolderDocker::queryUnder(Project::query())->heldBy($containerId)->get();

        foreach ($held as $store) {
            $this->daemons->stop($this->storeFolderOf($store->asResource()));
        }

        $this->commands->dispatchAfterCommit(
            new ReleaseProjectDockerCommand(ReleaseProjectDockerData::new($containerId)),
        );
    }

    /**
     * Stops the daemon of every folder of the project; their data stays.
     */
    public function stopProject(string $projectId): void
    {
        $stores = Project::query()->findOrFail($projectId)->dockerStores;

        foreach ($stores as $store) {
            $this->daemons->stop($this->storeFolderOf($store->asResource()));

            foreach ($store->writer_id as $writerId) {
                $this->daemons->refuseIn($writerId, 'off');
            }
        }
    }

    /**
     * Stops the daemon of each folder and deletes its socket folder and its data volume.
     *
     * @param  list<DockerStoreFolderData>  $folders
     * @return void
     */
    public function remove(array $folders): void
    {
        foreach ($folders as $removed) {
            $folder = $this->folderAt($removed->storageId, $removed->generation);

            $this->daemons->removeData($folder);

            $this->files->deleteDirectory($folder->folder());
        }
    }

    /**
     * Stops each daemon of the next page of held ones whose agent has no turn or background command and has not used it
     * for a quiet time.
     */
    public function stopIdle(): void
    {
        $unused = $this->nextUnusedStores();
        $working = array_flip($this->work->workingAmong($this->holdersOf($unused)));

        foreach ($unused as $store) {
            if (! self::isHeldByOneOf($store, $working)) {
                $this->daemons->stop($this->storeFolderOf($store->asResource()));
            }
        }
    }

    /**
     * The space of the disk every folder keeps its Docker on.
     */
    public function diskSpace(): DiskSpace
    {
        return $this->disks->read(MountSource::of($this->root));
    }

    /**
     * The next page of held stores that have not been used for a quiet time, after those the last round took, so busy
     * ones do not keep later ones waiting.
     *
     * @return Collection<int, FolderDocker>
     */
    private function nextUnusedStores(): Collection
    {
        $quietSince = CarbonImmutable::now()->subMinutes(self::QUIET_MINUTES);
        $held = FolderDocker::queryUnder(Project::query())->heldAndUnusedSince($quietSince)->orderBy('id');

        foreach (Option::fromValue($this->cache->get(self::IDLE_CURSOR)) as $after) {
            $held->afterStore($after);
        }

        $unused = $held->limit(self::IDLE_LIMIT)->get();

        if ($unused->count() < self::IDLE_LIMIT) {
            $this->cache->forget(self::IDLE_CURSOR);
        } else {
            $this->cache->forever(self::IDLE_CURSOR, $unused->last()->id);
        }

        return $unused;
    }

    /**
     * The agents that hold the stores.
     *
     * @param  Collection<int, FolderDocker>  $stores
     * @return list<string>
     */
    private function holdersOf(Collection $stores): array
    {
        $holders = [];

        foreach ($stores as $store) {
            foreach ($store->actor_id as $actorId) {
                $holders[] = $actorId;
            }
        }

        return array_values(array_unique($holders));
    }

    /**
     * Whether one of the agents holds the store; a store nobody holds is held by none of them.
     *
     * @param  FolderDocker  $store
     * @param  array<string, int>  $actorIds  keyed by the actor
     * @return bool
     */
    private static function isHeldByOneOf(FolderDocker $store, array $actorIds): bool
    {
        foreach ($store->actor_id as $actorId) {
            return isset($actorIds[$actorId]);
        }

        return false;
    }

    /**
     * The actor's ready checkout, when its project allows Docker and a domain lets the actor's agent use it.
     *
     * @param  string  $actorId
     * @return Option<ProjectCheckout>
     */
    private function eligibleCheckout(string $actorId): Option
    {
        $checkout = ProjectCheckout::query()->activeOf($actorId)->option();

        return $checkout->filter($this->usesDocker(...));
    }

    /**
     * Whether the checkout is ready and writes, its project allows Docker and a domain lets its agent use it.
     */
    private function usesDocker(ProjectCheckout $checkout): bool
    {
        return $checkout->status->is(ProjectCheckoutStatus::Ready)
            && $checkout->project->is_docker_allowed
            && ! $checkout->isReadOnly()
            && $this->isAllowed($checkout->actor_id);
    }

    /**
     * Whether a domain allows the actor's agent to use a project's Docker.
     */
    private function isAllowed(string $actorId): bool
    {
        $accesses = $this->journal->extensions()->implementing(DockerAccess::class)->make();

        return array_any($accesses, static fn (DockerAccess $access): bool => $access->allowsDocker($actorId));
    }

    /**
     * The socket folder of the checkout's folder generation, which the agent's container mounts.
     */
    private function socketFolderOf(ProjectCheckout $checkout): string
    {
        return $this->folderOf($checkout)->socket();
    }

    /**
     * Where the checkout's folder keeps its own Docker now; a folder that moved has a new one.
     */
    private function folderOf(ProjectCheckout $checkout): ProjectDockerFolder
    {
        return $this->folderAt($checkout->storage_id, $checkout->storage->generation);
    }

    /**
     * Where the store's folder generation keeps its own Docker.
     */
    private function storeFolderOf(FolderDockerResource $store): ProjectDockerFolder
    {
        return $this->folderAt($store->storageId, $store->generation);
    }

    /**
     * Where one generation of a folder keeps its own Docker.
     */
    private function folderAt(string $storageId, string $generation): ProjectDockerFolder
    {
        return new ProjectDockerFolder($this->root, $storageId, $generation);
    }
}
