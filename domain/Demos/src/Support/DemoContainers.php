<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Demos\Resources\DemoResource;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;

/**
 * The closed app container of a run and its relay, which alone sees the run's socket folder.
 */
final readonly class DemoContainers
{
    private const int OUTPUT_LINES = 20;

    private const int OUTPUT_LENGTH = 2000;

    private const string USER = '10001:10001';

    private const float RELAY_CORES = 0.1;

    private const int RELAY_MEMORY_BYTES = 64 * 1024 * 1024;

    private const string RELAY_FOLDER = '/run/demo';

    private const int OPEN_FOLDER = 0777;

    /**
     * Passes each connection of the socket on to the one port of the app's loopback.
     */
    private const string RELAY = <<<'JS'
        const net = require('net');
        const fs = require('fs');
        const [path, port] = process.argv.slice(1);
        try { fs.unlinkSync(path); } catch {}
        net.createServer((client) => {
            const app = net.connect(Number(port), '127.0.0.1');
            client.on('error', () => app.destroy());
            app.on('error', () => client.destroy());
            client.pipe(app).pipe(client);
        }).listen(path, () => fs.chmodSync(path, 0o666));
        JS;

    public function __construct(
        private DockerService $docker,
        private DemoSockets $sockets,
        private Filesystem $files,
        #[Config('demos.sockets_folder')]
        private string $socketsRoot,
        #[Config('demos.sources_folder')]
        private string $sourcesRoot,
    ) {}

    /**
     * Starts the app with its saved copy read only at /app, and no network but its own loopback.
     *
     * @param  DemoResource  $demo
     * @param  string  $imageId
     * @param  non-empty-list<string>  $command
     * @return string the id of the container
     */
    public function startApp(DemoResource $demo, string $imageId, array $command): string
    {
        $source = MountSource::of($this->sourcesRoot)
            ->folder(DemoSources::nameOf($demo->projectId, $demo->commit))
            ->readOnlyAt('/app');

        $start = new ContainerStart($imageId, self::nameOf($demo->id, $demo->runNumber, 'app'), $command)
            ->asUser(self::USER)
            ->isolatedWithin(ContainerLimit::ofBytes(MachineLimits::CPU_CORES, MachineLimits::MEMORY_BYTES))
            ->withMount($source);

        return $this->docker->startContainer($start)->id;
    }

    /**
     * Starts the relay in the app's network.
     *
     * @param  DemoResource  $demo
     * @param  string  $imageId
     * @param  string  $appContainerId
     * @return string the id of the container
     */
    public function startRelay(DemoResource $demo, string $imageId, string $appContainerId): string
    {
        $folder = $this->sockets->folderOf($demo->id, $demo->runNumber);

        $this->files->ensureDirectoryExists($folder, self::OPEN_FOLDER, true);

        $this->files->chmod($folder, self::OPEN_FOLDER);

        $socket = self::RELAY_FOLDER.'/'.DemoSockets::SOCKET_NAME;
        $command = ['node', '-e', self::RELAY, $socket, (string) $demo->port];

        $mount = MountSource::of($this->socketsRoot)->folder("{$demo->id}-{$demo->runNumber}")
            ->mountAt(self::RELAY_FOLDER, false);

        $start = new ContainerStart($imageId, self::nameOf($demo->id, $demo->runNumber, 'relay'), $command)
            ->asUser(self::USER)
            ->isolatedWithin(ContainerLimit::ofBytes(self::RELAY_CORES, self::RELAY_MEMORY_BYTES))
            ->sharingNetworkOf($appContainerId)
            ->withMount($mount);

        return $this->docker->startContainer($start)->id;
    }

    /**
     * Whether the container still runs; one that is gone does not.
     */
    public function isRunning(string $containerId): bool
    {
        try {
            return $this->docker->isRunning($containerId);
        } catch (RequestException $failure) {
            throw_unless($failure->response->notFound(), $failure);

            return false;
        }
    }

    /**
     * The last lines the container printed, the newest kept when they are long; none when it printed nothing or is gone.
     *
     * @param  string  $containerId
     * @return Option<string>
     */
    public function lastOutputOf(string $containerId): Option
    {
        try {
            $printed = trim($this->docker->recentLogsOf($containerId, self::OUTPUT_LINES));
        } catch (RequestException $failure) {
            throw_unless($failure->response->notFound(), $failure);

            return new None();
        }

        $output = Str::substr($printed, -self::OUTPUT_LENGTH);

        return Option::when(filled($output), static fn (): string => $output);
    }

    /**
     * Removes the containers of the demo's newest run, the relay first: by the id recorded, else by the name chosen
     * before the start.
     */
    public function remove(DemoResource $demo): void
    {
        foreach ([
            'relay' => $demo->relayContainerId,
            'app' => $demo->appContainerId,
        ] as $part => $recorded) {
            $this->removeById($recorded->getOrElse(self::nameOf($demo->id, $demo->runNumber, $part)));
        }
    }

    /**
     * Removes by their names the containers a run may have started.
     */
    public function removeRun(string $demoId, int $run): void
    {
        foreach (['relay', 'app'] as $part) {
            $this->removeById(self::nameOf($demoId, $run, $part));
        }
    }

    /**
     * Removes the container of the id; one that is gone is fine.
     */
    public function removeById(string $containerId): void
    {
        $this->docker->removeContainer($containerId);
    }

    /**
     * Removes the socket folder of the newest run.
     */
    public function removeSocket(DemoResource $demo): void
    {
        $this->files->deleteDirectory($this->sockets->folderOf($demo->id, $demo->runNumber));
    }

    /**
     * The name of a container of a run, chosen before it starts, so it is found also when its id was never recorded.
     */
    private static function nameOf(string $demoId, int $run, string $part): string
    {
        return "journal-demo-{$part}-{$demoId}-{$run}";
    }
}
