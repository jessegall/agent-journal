<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Projects\Contracts\DockerAccessProvider;
use App\Engine\Projects\Contracts\ProjectDocker;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Commands\ReleaseProjectDocker\ReleaseProjectDockerCommand;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectDockerStore;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Container\Container;
use Override;
use PhpOption\Option;

/**
 * Finds the folder an eligible writer reaches its project's Docker through, records who holds it, and lets it go.
 */
final readonly class ProjectDockerRunner implements ProjectDocker
{
    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
        private CommandBus $commands,
        private ProjectDockerDaemonLauncher $daemons,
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
     * Records that the start's container is the folder's live writer.
     */
    #[Override]
    public function register(ProgramStartOptions $start, string $containerId): void
    {
        foreach ($this->eligibleCheckout($start->actorId) as $checkout) {
            $grant = new GrantProjectDockerCommand($checkout->project_id, $checkout->storage_id, $containerId);

            $this->commands->dispatch($grant);

            $this->daemons->start($this->folderOf($checkout), $containerId);
        }
    }

    /**
     * Lets go of the folder the container held before it is removed.
     */
    #[Override]
    public function beforeRemoval(string $containerId): void
    {
        $held = ProjectDockerStore::queryUnder(Project::query())->heldBy($containerId)->get();

        foreach ($held as $store) {
            $this->daemons->stop($this->storeFolderOf($store));
        }

        $this->commands->dispatch(new ReleaseProjectDockerCommand($containerId));
    }

    // ----------[ Internals ]----------

    /**
     * The actor's ready checkout, when its project allows Docker and a domain lets the actor's agent use it.
     *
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
    private function storeFolderOf(ProjectDockerStore $store): ProjectDockerFolder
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
