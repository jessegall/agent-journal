<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Contracts\DockerApi;
use App\Docker\Contracts\DockerImage;
use App\Docker\Data\ContainerConfig;
use App\Docker\Data\ContainerUsage;
use App\Docker\Data\ExecConfig;
use App\Docker\Data\ExecStartConfig;
use App\Docker\Data\MachineCapacity;
use App\Docker\Dtos\BuildStep;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\ContainerSummary;
use App\Docker\Dtos\ExecStart;
use App\Docker\Dtos\ExecState;
use App\Docker\Exceptions\ContainerIdMissing;
use App\Docker\Support\DockerLogText;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Psr7\BufferStream;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use PharData;

/**
 * The Docker Engine API on the socket of the agent daemon: one method for each endpoint the journal calls, which builds
 * the request, sends it and returns what Docker responded.
 */
final readonly class DockerClient implements DockerApi
{
    /**
     * The longest a build may take: a first build downloads its base image and packages.
     */
    private const int BUILD_SECONDS_LIMIT = 900;

    /**
     * The longest a read of an attached output waits for bytes, so a silent command still lets its reader go on.
     */
    private const int READ_WAIT_SECOND_LIMIT = 1;

    public function __construct(
        private Factory $http,
        private FileService $files,
        #[Config('journal.docker.socket')]
        private string $socket,
        private DockerRequestDeadline $deadline,
    ) {}

    /**
     * Builds the image from its Dockerfile with the Dockerfile's folder as the context.
     */
    public function buildImage(DockerImage $image): void
    {
        $query = [
            't' => $image->name(),
            'dockerfile' => $image->dockerfileName(),
        ];

        $context = $this->contextOf($image->contextFolder());

        $response = $this->endpoint()
            ->timeout($this->deadline->limit(self::BUILD_SECONDS_LIMIT))
            ->withQueryParameters($query)
            ->withBody($context, 'application/x-tar')
            ->post('build')
            ->throw();

        foreach (self::stepsOf($response) as $step) {
            $step->assertSucceeded($image);
        }
    }

    public function hasImage(string $name): bool
    {
        $image = rawurlencode($name);
        $response = $this->endpoint()->get("images/{$image}/json");

        if ($response->notFound()) {
            return false;
        }

        return $response->throw()->successful();
    }

    /**
     * The steps a build answered with: one JSON object per line rather than one document, so each line is decoded on
     * its own; a failed step says so in its error field.
     *
     * @return list<BuildStep>
     */
    private static function stepsOf(Response $response): array
    {
        $lines = explode("\n", trim($response->body()));

        return array_map(self::stepOf(...), $lines);
    }

    private static function stepOf(string $line): BuildStep
    {
        return BuildStep::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * Creates the container under its name without starting it, labelled with the digest of its start, and returns the
     * id Docker gave it.
     */
    public function createContainer(ContainerStart $start): string
    {
        $config = ContainerConfig::fromStart($start->described());

        $response = $this->containers()
            ->withQueryParameters(['name' => $start->name])
            ->post('create', $config)
            ->throw();

        $id = $response->json('Id');

        if (! self::hasContainerId($id)) {
            throw ContainerIdMissing::forContainer($start->name);
        }

        return $id;
    }

    public function startContainer(string $containerId): void
    {
        $this->containers()->post("{$containerId}/start")->throw();
    }

    public function inspectContainer(string $containerId): ContainerInspection
    {
        $response = $this->containers()->get("{$containerId}/json")->throw();

        return ContainerInspection::from($response->json());
    }

    /**
     * The container under the name, running or not, if Docker holds one.
     */
    public function findContainer(string $name): ContainerInspection|null
    {
        $response = $this->containers()->get("{$name}/json");

        if ($response->notFound()) {
            return null;
        }

        return ContainerInspection::from($response->throw()->json());
    }

    /**
     * Stops the container; one that is gone already is as stopped as it gets.
     */
    public function stopContainer(string $containerId): void
    {
        $response = $this->containers()->post("{$containerId}/stop");

        if ($response->notFound()) {
            return;
        }

        $response->throw();
    }

    /**
     * Kills the container; one that is gone (404) or no longer running (409) has nothing left to kill.
     */
    public function killContainer(string $containerId): void
    {
        $response = $this->containers()->post("{$containerId}/kill");

        if (self::hasNothingToKill($response)) {
            return;
        }

        $response->throw();
    }

    /**
     * What the container printed so far, its output and its errors in the order they came.
     */
    public function containerLogs(string $containerId): string
    {
        $query = [
            'stdout' => 1,
            'stderr' => 1,
        ];

        return $this->containers()->get("{$containerId}/logs", $query)->throw()->body();
    }

    /**
     * Every container the daemon holds, running or not.
     *
     * @return list<ContainerSummary>
     */
    public function listContainers(): array
    {
        $listed = $this->containers()->get('json', ['all' => 1])->throw()->json();

        $containers = array_map(ContainerSummary::from(...), $listed);

        return array_values($containers);
    }

    /**
     * The container's last lines of output and errors, at most the number given.
     */
    public function recentLogs(string $containerId, int $lineLimit): string
    {
        $query = [
            'stdout' => 1,
            'stderr' => 1,
            'tail' => $lineLimit,
        ];

        $body = $this->containers()->get("{$containerId}/logs", $query)->throw()->body();

        return DockerLogText::of($body);
    }

    /**
     * Waits until the container's command ends, at most the seconds given, and returns its exit code.
     */
    public function waitForContainer(string $containerId, int $seconds): int
    {
        $response = $this->containers()->timeout($seconds)->post("{$containerId}/wait")->throw();

        return (int) $response->json('StatusCode');
    }

    /**
     * Removes the container; one that is gone already counts as removed.
     */
    public function removeContainer(string $containerId): void
    {
        $response = $this->containers()->withQueryParameters(['force' => 'true'])->delete($containerId);

        if ($response->notFound()) {
            return;
        }

        $response->throw();
    }

    public function removeStopped(string $containerId): void
    {
        $response = $this->containers()->delete($containerId);

        if (! $response->notFound()) {
            $response->throw();
        }
    }

    public function containerUsage(string $containerId): ContainerUsage
    {
        $response = $this->containers()->get("{$containerId}/stats", ['stream' => 'false'])->throw();

        return ContainerUsage::fromReport($response->fluent());
    }

    public function machineCapacity(): MachineCapacity
    {
        return MachineCapacity::from($this->endpoint()->get('info')->throw()->json());
    }

    public function daemonId(): string
    {
        $response = $this->endpoint()->get('info')->throw();
        $id = $response->json('ID');

        if ($this->isIdText($id)) {
            return $id;
        }

        return '';
    }

    /**
     * Prepares a command to run inside the running container, and returns the run's id.
     */
    public function createExec(string $containerId, ExecStart $start): string
    {
        $config = ExecConfig::fromStart($start);

        $response = $this->containers()->post("{$containerId}/exec", $config)->throw();

        return (string) $response->json('Id');
    }

    /**
     * Starts the exec with its output attached and hands back the stream: the request goes through the HTTP client on a
     * curl multi handler, whose transfer each read moves on by one wait of at most a second.
     */
    public function attachExec(string $execId): ExecOutput
    {
        $transfer = new CurlMultiHandler(['select_timeout' => self::READ_WAIT_SECOND_LIMIT]);
        $received = new BufferStream(PHP_INT_MAX);

        $exchange = $this->exec()
            ->setHandler($transfer)
            ->async()
            ->timeout(0)
            ->withOptions(['sink' => $received])
            ->post("{$execId}/start", ExecStartConfig::attached())
            ->buildPromise();

        return new ExecOutput($transfer, $received, $exchange, $execId);
    }

    public function startDetachedExec(string $execId): void
    {
        $this->exec()->post("{$execId}/start", ExecStartConfig::detached())->throw();
    }

    public function inspectExec(string $execId): ExecState
    {
        $response = $this->exec()->get("{$execId}/json")->throw();

        return ExecState::from($response->json());
    }

    /**
     * The folder as the tar archive Docker takes for a build's context.
     */
    private function contextOf(string $folder): string
    {
        return $this->files->scratchFolder(function (FilePath $scratch) use ($folder): string {
            $archive = $scratch->child('context.tar');
            new PharData($this->files->realPath($scratch).'/context.tar')->buildFromDirectory($folder);

            return $this->files->read($archive);
        });
    }

    /**
     * A request about containers, its address relative to /containers.
     */
    private function containers(): PendingRequest
    {
        return $this->endpoint('containers');
    }

    /**
     * A request about execs, its address relative to /exec.
     */
    private function exec(): PendingRequest
    {
        return $this->endpoint('exec');
    }

    /**
     * A request to the Docker Engine API on the agent daemon's socket, its address relative to the path.
     */
    private function endpoint(string $path = ''): PendingRequest
    {
        return $this->http
            ->baseUrl("http://docker/{$path}")
            ->timeout($this->deadline->limit(30))
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }

    /** @phpstan-assert-if-true string $id */
    private function isIdText(mixed $id): bool
    {
        return is_string($id);
    }

    /** @phpstan-assert-if-true =string $id */
    private static function hasContainerId(mixed $id): bool
    {
        return is_string($id) && trim($id) !== '';
    }

    private static function hasNothingToKill(Response $response): bool
    {
        return $response->notFound() || $response->conflict();
    }
}
