<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\BuildCacheCeiling;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\NamedVolumeRemover;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use Illuminate\Support\Arr;
use SensitiveParameter;

/**
 * Starts and stops the rootless Docker daemon of one project folder, which answers on the socket in the folder's socket
 * folder and keeps its images and containers in the folder's data folder.
 */
final readonly class ProjectDockerDaemonLauncher
{
    private const string IMAGE = 'journal-project-docker';

    private const string DOCKERFILE = 'domain/Projects/resources/docker/Dockerfile';

    private const string SOCKET_FOLDER = '/project-api';

    private const string DATA_FOLDER = '/home/rootless/.local/share/docker';

    /**
     * The folder the image declares for a Docker run by root, which the rootless daemon never uses; covered so it gets
     * no volume of its own.
     */
    private const string ROOTFUL_DATA_FOLDER = '/var/lib/docker';

    private const int STOP_GRACE_SECONDS = 10;

    /**
     * What the daemon clears once it answers: images without a name, and the oldest build cache above the limit. Never a
     * volume, as that can hold a database.
     */
    private const string CLEARING = 'until docker version > /dev/null 2>&1; do sleep 1; done; '
        .'docker image prune --force; docker builder prune --force --max-used-space %dB';

    /**
     * The limit of a daemon's build cache while none is known.
     */
    private const int LEAST_CACHE_BYTES = 5368709120;

    /**
     * Opens the door at the socket in the writer's container (journal-docker-door.sh). An image made before that has
     * none.
     */
    private const string OPENING = '! command -v journal-docker-door > /dev/null || exec journal-docker-door open';

    /**
     * The label that names the container whose network the daemon shares.
     */
    private const string WRITER_LABEL = 'journal.project-docker.writer';

    public function __construct(
        private DockerService $docker,
        private MachineShares $shares,
        private NamedVolumeRemover $volumes,
        private BuildCacheCeiling $ceiling,
    ) {}

    /**
     * The daemons of projects among the containers that run, by their name.
     *
     * @param  array<int, ContainerSummary>  $containers
     * @return array<string, ContainerSummary>
     */
    public function running(array $containers): array
    {
        $daemons = [];

        foreach ($containers as $container) {
            $isDaemon = str_starts_with($container->name(), ProjectDockerFolder::NAME_PREFIX);

            if ($isDaemon && $container->isRunning()) {
                $daemons[$container->name()] = $container;
            }
        }

        return $daemons;
    }

    /**
     * The containers whose network the daemons share.
     *
     * @param  array<string, ContainerSummary>  $daemons
     * @return list<string>
     */
    public function writersOf(array $daemons): array
    {
        $writers = [];

        foreach ($daemons as $daemon) {
            foreach (Option::fromArraysValue($daemon->labels, self::WRITER_LABEL) as $writer) {
                $writers[] = $writer;
            }
        }

        return $writers;
    }

    /**
     * The paths the daemon has the project's folders at, without those of Git, some of which are a single file.
     *
     * @param  ContainerSummary  $daemon
     * @return list<string>
     */
    public function projectFoldersOf(ContainerSummary $daemon): array
    {
        $own = [self::SOCKET_FOLDER, self::DATA_FOLDER, self::ROOTFUL_DATA_FOLDER, WorkingFolderReader::SCRATCH_FOLDER];

        return array_values(Arr::reject(
            array_diff($daemon->mountTargets(), $own),
            static fn (string $path): bool => in_array('.git', explode('/', $path), true),
        ));
    }

    /**
     * The actor's container that names itself so, by the id Docker gave it; none for a container of someone else.
     *
     * @param  string  $actorId
     * @param  string  $container
     * @return Option<string>
     */
    public function writerOf(string $actorId, string $container): Option
    {
        $label = ContainerStart::ACTOR_LABEL;

        return $this->docker->inspectNamed($container)
            ->filter(static fn (ContainerInspection $found): bool => $found->hasLabel($label, $actorId))
            ->map(static fn (ContainerInspection $found): string => $found->id);
    }

    /**
     * Whether a container of someone other than the actor mounts the folder's socket folder, running or not.
     */
    public function isReachedBesides(ProjectDockerFolder $folder, string $actorId): bool
    {
        $socket = $folder->socket();
        $daemonName = $folder->daemonName();

        return array_any(
            $this->docker->containers(),
            static fn (ContainerSummary $container): bool => $container->mountsFolder($socket)
                && $container->name() !== $daemonName
                && ! $container->actorId()->isSameAs(new Some($actorId)),
        );
    }

    /**
     * Whether Docker holds the volume of the daemon's data.
     */
    public function hasData(ProjectDockerFolder $folder): bool
    {
        return $this->docker->inspectVolume($folder->dataVolume())->isDefined();
    }

    /**
     * Stops a daemon that serves another container while this one mounts the folder's socket folder.
     */
    public function stopWhenReachedBy(ProjectDockerFolder $folder, string $containerId): void
    {
        $daemon = $this->docker->inspectNamed($folder->daemonName());

        if ($daemon->isEmpty() || $daemon->filter($this->serves(?, $containerId))->isDefined()) {
            return;
        }

        $socket = $folder->socket();

        $reaching = $this->docker->inspectNamed($containerId)->filter(
            static fn (ContainerInspection $found): bool => $found->mountsFolder($socket),
        );

        if ($reaching->isDefined()) {
            $this->stop($folder);
        }
    }

    /**
     * Stops the daemon when it has a mount at the path.
     */
    public function stopWhenMounting(ProjectDockerFolder $folder, string $target): void
    {
        $daemon = $this->docker->inspectNamed($folder->daemonName());

        $mounting = $daemon->filter(
            static fn (ContainerInspection $found): bool => in_array($target, $found->mountTargets(), true),
        );

        if ($mounting->isDefined()) {
            $this->stop($folder);
        }
    }

    /**
     * Has the first connection in the writer's container start the daemon, which asks for it with the token of the
     * writer's run; one that serves the writer stays, and one of an earlier writer stops.
     */
    public function startOnFirstUse(
        ProjectDockerFolder $folder,
        string $writerId,
        #[SensitiveParameter]
        string $token,
    ): void {
        $daemon = $this->docker->inspectNamed($folder->daemonName());

        if ($daemon->filter($this->serves(?, $writerId))->isDefined()) {
            return;
        }

        if ($daemon->isDefined()) {
            $this->stop($folder);
        }

        $environment = new EnvironmentVariableBag()->with(DriverStartOptions::TOKEN_VARIABLE, $token);
        $opening = new ExecStart(['sh', '-c', self::OPENING], $environment);

        $execId = $this->docker->createExec($writerId, $opening);

        $this->docker->runDetachedExec($execId);
    }

    /**
     * Opens a door that explains why this container cannot use Docker.
     */
    public function refuseIn(string $writerId, string $reason): void
    {
        $environment = new EnvironmentVariableBag()->with('JOURNAL_DOCKER_REFUSAL', $reason);
        $opening = new ExecStart(['sh', '-c', self::OPENING], $environment);
        $execId = $this->docker->createExec($writerId, $opening);

        $this->docker->runDetachedExec($execId);
    }

    /**
     * Starts the daemon on the network of the writer's container with the writer's project folder mounted where the
     * writer has it, in place of one started for an earlier writer; a daemon that already serves the writer stays.
     *
     * @param  ProjectDockerFolder  $folder
     * @param  string  $writerId
     * @param  list<Mount>  $projectMounts
     * @return void
     */
    public function start(ProjectDockerFolder $folder, string $writerId, array $projectMounts): void
    {
        $daemon = $this->docker->inspectNamed($folder->daemonName());
        $serving = $daemon->filter($this->serves(?, $writerId));

        if ($serving->isDefined()) {
            return;
        }

        $this->stop($folder);

        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));

        $start = new ContainerStart(
            image: self::IMAGE,
            name: $folder->daemonName(),
            command: ['dockerd', '--host=unix://'.self::SOCKET_FOLDER.'/docker.sock', '--group=0'],
            mounts: [
                Mount::writable($folder->socket(), self::SOCKET_FOLDER),
                Mount::writable($folder->dataVolume(), self::DATA_FOLDER),
                Mount::mask(self::ROOTFUL_DATA_FOLDER),
                ...$projectMounts,
            ],
            labels: [self::WRITER_LABEL => $writerId],
        );

        $daemonStart = $start->asDockerDaemonOn($writerId)->limitedTo($this->shares->limitPerContainer());

        $this->clear($this->docker->startContainer($daemonStart)->id);
    }

    /**
     * Has the daemon clear what earlier work left in the folder's volume, beside the work that starts now.
     */
    private function clear(string $daemonId): void
    {
        $environment = new EnvironmentVariableBag()->with('DOCKER_HOST', 'unix://'.self::SOCKET_FOLDER.'/docker.sock');
        $limit = $this->ceiling->bytes()->getOrElse(self::LEAST_CACHE_BYTES);
        $clearing = new ExecStart(['sh', '-c', sprintf(self::CLEARING, $limit)], $environment);

        $this->docker->runDetachedExec($this->docker->createExec($daemonId, $clearing));
    }

    /**
     * Deletes the volume of the daemon's images, containers and volumes; the daemon is stopped first.
     */
    public function removeData(ProjectDockerFolder $folder): void
    {
        $this->stop($folder);

        $this->volumes->remove($folder->dataVolume());
    }

    /**
     * Stops and removes the daemon; its data stays in its volume.
     */
    public function stop(ProjectDockerFolder $folder): void
    {
        $daemon = $this->docker->inspectNamed($folder->daemonName());

        foreach ($daemon as $found) {
            $this->docker->stopContainer($found->id, self::STOP_GRACE_SECONDS);

            $this->docker->removeContainer($found->id);
        }
    }

    /**
     * Whether the daemon runs on the network of the writer's container.
     */
    private function serves(ContainerInspection $daemon, string $writerId): bool
    {
        $labels = $daemon->config->labels;
        $isWriter = array_key_exists(self::WRITER_LABEL, $labels) && $labels[self::WRITER_LABEL] === $writerId;

        return $isWriter && $daemon->isRunning();
    }
}
