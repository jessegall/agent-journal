<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\DiskSpaceReader;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\DockerAccessProvider;
use App\Engine\Projects\Contracts\ProjectDocker;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\ProcessReader;
use Carbon\CarbonImmutable;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Commands\RefuseProjectDocker\RefuseProjectDockerCommand;
use Domain\Projects\Commands\ReleaseProjectDocker\ReleaseProjectDockerCommand;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Data\ReleaseProjectDockerData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Finds the folder an eligible writer reaches its project's Docker through, records who holds it, and lets it go.
 */
final readonly class ProjectDockerRunner implements ProjectDocker
{
    /**
     * How long a held daemon stays without use before it stops.
     */
    private const int QUIET_MINUTES = 15;

    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
        private CommandBus $commands,
        private ProjectDockerDaemonLauncher $daemons,
        private LinkKeyFinder $keys,
        private DriverRunStore $runs,
        private ProcessReader $processes,
        private DiskSpaceReader $disks,
        private Filesystem $files,
        #[Config('journal.projects.docker_root')]
        private string $root,
    ) {}

    /**
     * The folder to mount at the agent's project-docker socket, or none when the start is not an eligible writer of a
     * project that allows Docker. It writes nothing: the store is made when the container is registered.
     *
     * @return Option<string>
     */
    #[Override]
    public function directoryFor(ProgramStartOptions $start): Option
    {
        return $this->eligibleCheckout($start->actorId)->map($this->socketFolderOf(...));
    }

    /**
     * Records that the start's container is the folder's live writer and starts its Docker; a folder that holds a journal
     * link key its Docker could reach gets none, and its store says why.
     */
    #[Override]
    public function register(ProgramStartOptions $start, string $containerId): void
    {
        foreach ($this->eligibleCheckout($start->actorId) as $checkout) {
            if ($this->keys->holdsKey($this->projectMountsOf($start))) {
                $this->commands->dispatch(new RefuseProjectDockerCommand($checkout->project_id, $checkout->storage_id));
            } else {
                $this->grantAndStart($start, $checkout, $containerId);
            }
        }
    }

    /**
     * Records the container as the folder's live writer and starts the folder's Docker.
     */
    private function grantAndStart(ProgramStartOptions $start, ProjectCheckout $checkout, string $containerId): void
    {
        $grant = new GrantProjectDockerCommand(
            $checkout->project_id,
            $checkout->storage_id,
            $containerId,
            $start->actorId,
        );

        $this->commands->dispatch($grant);

        $this->daemons->start($this->folderOf($checkout), $containerId, $this->projectMountsOf($start));
    }

    /**
     * Lets go of the folder the container held before it is removed.
     */
    #[Override]
    public function beforeRemoval(string $containerId): void
    {
        $held = FolderDocker::queryUnder(Project::query())->heldBy($containerId)->get();

        foreach ($held as $store) {
            $this->daemons->stop($this->storeFolderOf($store));
        }

        $this->commands->dispatch(
            new ReleaseProjectDockerCommand(ReleaseProjectDockerData::from(['container' => $containerId])),
        );
    }

    /**
     * Stops the daemon of every folder of the project; their data stays.
     */
    public function stopProject(string $projectId): void
    {
        $stores = Project::query()->findOrFail($projectId)->dockerStores;

        foreach ($stores as $store) {
            $this->daemons->stop($this->storeFolderOf($store));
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
     * Stops each held daemon whose agent has no turn or background command and has not used it for a quiet time.
     */
    public function stopIdle(): void
    {
        $quietSince = CarbonImmutable::now()->subMinutes(self::QUIET_MINUTES);
        $unused = FolderDocker::queryUnder(Project::query())->heldAndUnusedSince($quietSince)->get();

        foreach ($unused->reject($this->isInUse(...)) as $store) {
            $this->daemons->stop($this->storeFolderOf($store));
        }
    }

    /**
     * Whether the daemon of the store's folder runs now.
     */
    public function isRunning(FolderDocker $store): bool
    {
        return $this->daemons->isRunning($this->storeFolderOf($store));
    }

    /**
     * The space of the disk every folder keeps its Docker on.
     */
    public function diskSpace(): DiskSpace
    {
        return $this->disks->read($this->root);
    }

    /**
     * The mounts of the start's project folder and what is hidden in it, so the daemon sees its files where the agent does.
     *
     * @param  ProgramStartOptions  $start
     * @return list<Mount>
     */
    private function projectMountsOf(ProgramStartOptions $start): array
    {
        return array_values(array_filter($start->mounts, self::isInProjectFolder(...)));
    }

    /**
     * Whether the mount stands at or under the project folder.
     */
    private static function isInProjectFolder(Mount $mount): bool
    {
        return str_starts_with($mount->target, ProjectFolderSource::FOLDER);
    }

    /**
     * Whether the agent holding the store has a turn that has not ended or a command running in the background; a store
     * nobody holds is not in use.
     */
    private function isInUse(FolderDocker $store): bool
    {
        foreach ($store->actor_id as $actorId) {
            $hasOpenRun = $this->runs->openRunOfActor($actorId)->isDefined();

            return $hasOpenRun || $this->processes->runningInBackgroundOf($actorId) !== [];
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
        $checkout = ProjectCheckout::query()->activeOf($actorId)->withStatus(ProjectCheckoutStatus::Ready)->option();

        return $checkout->filter($this->usesDocker(...));
    }

    /**
     * Whether the checkout's project allows Docker and a domain lets the checkout's agent use it.
     */
    private function usesDocker(ProjectCheckout $checkout): bool
    {
        return $checkout->project->docker_allowed && $this->isAllowed($checkout->actor_id);
    }

    /**
     * Whether a domain allows the actor's agent to use a project's Docker.
     */
    private function isAllowed(string $actorId): bool
    {
        foreach ($this->domains->providing(DockerAccessProvider::class) as $domain) {
            $access = $this->container->make($domain->dockerAccess());

            if ($access->allowsDocker($actorId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The socket folder of the checkout's folder generation, which the agent's container mounts.
     */
    private function socketFolderOf(ProjectCheckout $checkout): string
    {
        return $this->folderOf($checkout)->socket();
    }

    /**
     * Where the checkout's folder generation keeps its own Docker.
     */
    private function folderOf(ProjectCheckout $checkout): ProjectDockerFolder
    {
        return $this->folderAt($checkout->storage_id, $checkout->generation);
    }

    /**
     * Where the store's folder generation keeps its own Docker.
     */
    private function storeFolderOf(FolderDocker $store): ProjectDockerFolder
    {
        return $this->folderAt($store->storage_id, $store->generation);
    }

    /**
     * Where one generation of a folder keeps its own Docker.
     */
    private function folderAt(string $storageId, string $generation): ProjectDockerFolder
    {
        return ProjectDockerFolder::from([
            'root' => $this->root,
            'storageId' => $storageId,
            'generation' => $generation,
        ]);
    }
}
