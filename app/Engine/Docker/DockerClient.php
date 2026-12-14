<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Data\ContainerConfigData;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\ExecConfigData;
use App\Engine\Docker\Data\ExecStartConfigData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dtos\BuildStep;
use App\Engine\Docker\Dtos\ContainerInspection;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\ContainerSummary;
use App\Engine\Docker\Dtos\ExecStart;
use App\Engine\Docker\Dtos\ExecState;
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Support\DockerLogText;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Psr7\BufferStream;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use PharData;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The Docker Engine API on the agent daemon's socket: one method for each endpoint the journal calls, which builds the
 * request, sends it and returns Docker's response.
 */
final readonly class DockerClient
{
    /**
     * The longest a build may take: a first build downloads its base image and packages.
     */
    private const int BUILD_SECONDS_LIMIT = 900;

    /**
     * The longest a read of an attached output waits for bytes, so a silent command does not block its reader.
     */
    private const int READ_WAIT_SECOND_LIMIT = 1;

    public function __construct(
        private Factory $http,
        private Filesystem $files,
        #[Config('journal.docker.socket')]
        private string $socket,
    ) {}

    /**
     * Builds the image from its Dockerfile with the Dockerfile's folder as the context, and returns each step of it.
     *
     * @param  DockerImage  $image
     * @return array<int, BuildStep>
     */
    public function buildImage(DockerImage $image): array
    {
        $query = [
            't' => $image->name(),
            'dockerfile' => $image->dockerfileName(),
        ];

        $context = $this->contextOf($image->contextFolder());

        $response = $this->endpoint()
            ->timeout(self::BUILD_SECONDS_LIMIT)
            ->withQueryParameters($query)
            ->withBody($context, 'application/x-tar')
            ->post('build')
            ->throw();

        return self::stepsOf($response);
    }

    /**
     * Whether Docker holds the image.
     */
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
     * @param  Response  $response
     * @return list<BuildStep>
     */
    private static function stepsOf(Response $response): array
    {
        $lines = explode("\n", trim($response->body()));

        return array_map(BuildStep::fromLine(...), $lines);
    }

    /**
     * Creates the container under its name without starting it, and returns the id Docker gave it.
     */
    public function createContainer(ContainerStart $start): string
    {
        $config = ContainerConfigData::fromStart($start);

        $response = $this->containers()
            ->withQueryParameters(['name' => $start->name])
            ->post('create', $config)
            ->throw();

        return (string) $response->json('Id');
    }

    /**
     * Starts the container.
     */
    public function startContainer(string $containerId): void
    {
        $this->containers()->post("{$containerId}/start")->throw();
    }

    /**
     * What Docker reports of the container.
     */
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
    public function stopContainer(string $containerId, int $graceSeconds): void
    {
        $response = $this->containers()->withQueryParameters(['t' => $graceSeconds])->post("{$containerId}/stop");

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

        $body = $this->containers()->get("{$containerId}/logs", $query)->throw()->body();

        return DockerLogText::of($body);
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
     * Makes the volume with the labels, or keeps the one of that name Docker holds already, whatever its labels. Docker's
     * answer leaves out the labels of a volume that was there, so the volume is read with findVolume.
     *
     * @param  string  $name
     * @param  array<string, string>  $labels
     * @return void
     */
    public function createVolume(string $name, array $labels): void
    {
        $this->endpoint()->post('volumes/create', ['Name' => $name, 'Labels' => $labels])->throw();
    }

    /**
     * The volume of that name; none when Docker holds none.
     *
     * @param  string  $name
     * @return Option<VolumeInspection>
     */
    public function findVolume(string $name): Option
    {
        $response = $this->endpoint()->get("volumes/{$name}");

        if ($response->notFound()) {
            return None::create();
        }

        return new Some(VolumeInspection::from($response->throw()->json()));
    }

    /**
     * Whether any container, running or stopped, has the volume mounted.
     */
    public function hasContainerWithVolume(string $name): bool
    {
        $filters = json_encode(['volume' => [$name]], JSON_THROW_ON_ERROR);
        $listed = $this->containers()->get('json', ['all' => 1, 'filters' => $filters])->throw()->json();

        return $listed !== [];
    }

    /**
     * Deletes the volume of that name; one Docker no longer holds counts as deleted.
     */
    public function deleteVolume(string $name): void
    {
        $response = $this->endpoint()->delete("volumes/{$name}");

        if (! $response->notFound()) {
            $response->throw();
        }
    }

    /**
     * Every volume that carries the installation's label.
     *
     * @param  string  $installationId
     * @return list<VolumeInspection>
     */
    public function listVolumes(string $installationId): array
    {
        $label = VolumeLabel::Installation->value."={$installationId}";
        $filters = json_encode(['label' => [$label]], JSON_THROW_ON_ERROR);
        $listed = $this->endpoint()->get('volumes', ['filters' => $filters])->throw()->collect('Volumes');

        $volumes = array_map(VolumeInspection::from(...), $listed->all());

        return array_values($volumes);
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

    /**
     * The container's current memory and CPU use.
     */
    public function containerUsage(string $containerId): ContainerUsageData
    {
        $response = $this->containers()->get("{$containerId}/stats", ['stream' => 'false'])->throw();

        return ContainerUsageData::fromReport($response->fluent());
    }

    /**
     * The CPUs and memory of the machine Docker runs on.
     */
    public function machineCapacity(): MachineCapacityData
    {
        return MachineCapacityData::from($this->endpoint()->get('info')->throw()->json());
    }

    /**
     * Prepares a command to run inside the running container, and returns the run's id.
     */
    public function createExec(string $containerId, ExecStart $start): string
    {
        $config = ExecConfigData::fromStart($start);

        $response = $this->containers()->post("{$containerId}/exec", $config)->throw();

        return (string) $response->json('Id');
    }

    /**
     * Starts the exec with its output attached and returns the stream. The request goes through the HTTP client on a
     * curl multi handler, and each read waits at most a second.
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
            ->post("{$execId}/start", ExecStartConfigData::attached())
            ->buildPromise();

        return new ExecOutput($transfer, $received, $exchange, $execId);
    }

    /**
     * Starts the prepared run without reading its output.
     */
    public function startDetachedExec(string $execId): void
    {
        $this->exec()->post("{$execId}/start", ExecStartConfigData::detached())->throw();
    }

    /**
     * What Docker reports of the run.
     */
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
        $scratch = storage_path('framework/docker-contexts/'.Str::ulid());

        $this->files->ensureDirectoryExists($scratch);

        $archive = "{$scratch}/context.tar";

        new PharData($archive)->buildFromDirectory($folder);

        $context = $this->files->get($archive);

        $this->files->deleteDirectory($scratch);

        return $context;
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
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }

    /**
     * Whether the answer says the container is gone or not running, so nothing is left to kill.
     */
    private static function hasNothingToKill(Response $response): bool
    {
        return $response->notFound() || $response->conflict();
    }
}
