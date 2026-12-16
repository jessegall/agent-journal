<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\Mount;
use Illuminate\Filesystem\Filesystem;
use PhpOption\Option;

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

    private const int STOP_GRACE_SECONDS = 10;

    /**
     * The daemon's own user, mapped to an id of its own by the agents' Docker, writes the folders.
     */
    private const int SHARED_FOLDER_MODE = 0777;

    /**
     * The label that names the container whose network the daemon shares.
     */
    private const string WRITER_LABEL = 'journal.project-docker.writer';

    public function __construct(
        private DockerService $docker,
        private Filesystem $files,
    ) {}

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
        $daemon = Option::fromValue($this->docker->inspectNamed($folder->daemonName()));
        $serving = $daemon->filter(fn (ContainerInspection $found): bool => $this->serves($found, $writerId));

        if ($serving->isDefined()) {
            return;
        }

        $this->stop($folder);

        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));
        $this->files->ensureDirectoryExists($folder->data());
        $this->files->chmod($folder->data(), self::SHARED_FOLDER_MODE);

        $start = ContainerStart::from([
            'image' => self::IMAGE,
            'name' => $folder->daemonName(),
            'command' => [
                'dockerd',
                '--host=unix://'.self::SOCKET_FOLDER.'/docker.sock',
                '--group=0',
            ],
            'mounts' => [
                Mount::writable($folder->socket(), self::SOCKET_FOLDER),
                Mount::writable($folder->data(), self::DATA_FOLDER),
                ...$projectMounts,
            ],
            'labels' => [
                self::WRITER_LABEL => $writerId,
            ],
        ]);

        $this->docker->startContainer($start->asDockerDaemonOn($writerId));
    }

    /**
     * Whether the folder's daemon runs.
     */
    public function isRunning(ProjectDockerFolder $folder): bool
    {
        $daemon = Option::fromValue($this->docker->inspectNamed($folder->daemonName()));

        return $daemon->filter(static fn (ContainerInspection $found): bool => $found->isRunning())->isDefined();
    }

    /**
     * Stops and removes the daemon; its data stays in the folder.
     */
    public function stop(ProjectDockerFolder $folder): void
    {
        $daemon = Option::fromValue($this->docker->inspectNamed($folder->daemonName()));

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
        $writer = $daemon->config->labels[self::WRITER_LABEL] ?? '';

        return $writer === $writerId && $daemon->isRunning();
    }
}
