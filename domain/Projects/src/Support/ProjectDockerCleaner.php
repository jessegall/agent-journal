<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\SocketDockers;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\ReachableDocker;
use App\Engine\Docker\UnusedImageCleaner;
use Carbon\CarbonImmutable;
use Domain\Projects\Dto\ComposeImages;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Psr\Log\LoggerInterface;

/**
 * Clears the Docker of one project a round, by the rules of the agents' one: of those that run and whose agent does
 * no work, the one that waited longest. A stopped one is never started for it.
 */
final readonly class ProjectDockerCleaner
{
    /**
     * How long a daemon that was cleared is left alone.
     */
    private const int DUE_MINUTES = 60;

    /**
     * Where the time each running daemon was last cleared is kept, by its name.
     */
    private const string CLEARED_KEY = 'projects.docker-cleared';

    /**
     * How the key of the unused images of one daemon begins.
     */
    private const string UNUSED_KEY = 'projects.docker-unused.';

    private const int KEPT_SECONDS = 31536000;

    public function __construct(
        private DockerService $docker,
        private ReachableDocker $reachable,
        private SocketDockers $sockets,
        private UnusedImageCleaner $cleaner,
        private ProjectDockerDaemonLauncher $daemons,
        private ComposeImageReader $composeFiles,
        private OngoingWorkReader $work,
        private Repository $cache,
        private LoggerInterface $log,
        #[Config('projects.docker_root')]
        private string $root,
    ) {}

    /**
     * Clears the next daemon that is due; none while none runs, each was cleared lately or its agent works, as a build
     * or a pull only runs then.
     */
    public function clearNext(): void
    {
        $running = $this->daemons->running($this->reachable->listed($this->docker->containers(...)));
        $clearedAt = array_intersect_key($this->cache->get(self::CLEARED_KEY, []), $running);
        $due = $this->dueAmong($running, $clearedAt);

        if ($due === []) {
            return;
        }

        $stores = $this->storesOf($due);

        foreach ($due as $name => $daemon) {
            if (! isset($stores[$name])) {
                continue;
            }

            $clearedAt[$name] = CarbonImmutable::now()->getTimestamp();

            $this->cache->put(self::CLEARED_KEY, $clearedAt, self::KEPT_SECONDS);

            $this->clear($daemon, $stores[$name]);

            return;
        }
    }

    /**
     * The daemons not cleared lately, the one that waited longest first; one never cleared comes before all.
     *
     * @param  array<string, ContainerSummary>  $running
     * @param  array<string, int>  $clearedAt
     * @return array<string, ContainerSummary>
     */
    private function dueAmong(array $running, array $clearedAt): array
    {
        $latest = CarbonImmutable::now()->subMinutes(self::DUE_MINUTES)->getTimestamp();
        $waited = array_filter($clearedAt, static fn (int $last): bool => $last <= $latest);
        $due = array_diff_key($running, $clearedAt);

        asort($waited);

        foreach (array_keys($waited) as $name) {
            $due[$name] = $running[$name];
        }

        return $due;
    }

    /**
     * The store each of the daemons serves now, for those whose agent has no turn and no background command.
     *
     * @param  array<string, ContainerSummary>  $daemons
     * @return array<string, FolderDocker>
     */
    private function storesOf(array $daemons): array
    {
        $writers = $this->daemons->writersOf($daemons);
        $held = FolderDocker::queryUnder(Project::query())->heldByOneOf($writers)->with('root')->get();
        $holders = [];

        foreach ($held as $store) {
            foreach ($store->actor_id as $actorId) {
                $holders[] = $actorId;
            }
        }

        $working = array_flip($this->work->workingAmong(array_values(array_unique($holders))));
        $idle = [];

        foreach ($held as $store) {
            $isBusy = array_any(
                $store->actor_id->map(static fn (string $actorId): array => [$actorId])->getOrElse([]),
                static fn (string $actorId): bool => isset($working[$actorId]),
            );

            if (! $isBusy) {
                $idle[$this->folderOf($store)->daemonName()] = $store;
            }
        }

        return $idle;
    }

    /**
     * Clears one daemon through its own socket, and writes one line when something went.
     */
    private function clear(ContainerSummary $daemon, FolderDocker $store): void
    {
        $docker = $this->sockets->at($this->folderOf($store)->socket().'/docker.sock');

        try {
            $images = $docker->images();
        } catch (ConnectionException $failure) {
            $this->log->info('The Docker of a project did not answer its clearing.', [
                'project' => $store->root->name,
                'reason' => $failure->getMessage(),
            ]);

            return;
        }

        $named = $this->namedBy($daemon, $images);
        $isKept = $named->isNamed(...);
        $cleared = $this->cleaner->clear($docker, $images, $isKept, self::UNUSED_KEY.$daemon->name());

        $cleared->writeTo($this->log, "Docker cleanup of project {$store->root->name}");
    }

    /**
     * What the project's compose files name; they are only read when an image has a name.
     *
     * @param  ContainerSummary  $daemon
     * @param  array<int, ImageListing>  $images
     * @return ComposeImages
     */
    private function namedBy(ContainerSummary $daemon, array $images): ComposeImages
    {
        if (array_all($images, static fn (ImageListing $image): bool => $image->names() === [])) {
            return new ComposeImages([]);
        }

        return $this->composeFiles->namedIn($daemon->id, $this->daemons->projectFoldersOf($daemon));
    }

    /**
     * Where the store's folder generation keeps its own Docker.
     */
    private function folderOf(FolderDocker $store): ProjectDockerFolder
    {
        return new ProjectDockerFolder($this->root, $store->storage_id, $store->generation);
    }
}
