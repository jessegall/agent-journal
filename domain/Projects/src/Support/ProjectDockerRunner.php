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
use Domain\Projects\Models\ProjectCheckout;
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
        return $this->eligibleCheckout($start->actorId)->map($this->directoryOf(...));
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
        }
    }

    /**
     * Lets go of the folder the container held before it is removed.
     */
    #[Override]
    public function beforeRemoval(string $containerId): void
    {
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
     * The folder of the checkout's folder generation, where its Docker lives.
     */
    private function directoryOf(ProjectCheckout $checkout): string
    {
        return "{$this->root}/{$checkout->storage_id}/{$checkout->generation}";
    }
}
