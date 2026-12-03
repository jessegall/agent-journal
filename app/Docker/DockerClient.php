<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Contracts\DockerImage;
use App\Docker\Dtos\BuildStep;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\ExecStart;
use App\Docker\Dtos\ExecState;
use App\Docker\Dtos\Mount;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Psr7\BufferStream;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use PharData;

/**
 * The Docker Engine API on the socket of the agent daemon: one method for each endpoint the journal calls, which builds
 * the request, sends it and returns what Docker responded.
 */
final readonly class DockerClient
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
        private Files $files,
        #[Config('journal.docker.socket')]
        private string $socket,
    ) {}

    /**
     * Builds the image from its Dockerfile with the Dockerfile's folder as the context, and returns each step of it.
     *
     * @return array<int, BuildStep>
     */
    public function buildImage(DockerImage $image): array
    {
        $query = [
            't' => $image->name(),
            'dockerfile' => basename($image->dockerfile()),
        ];

        $context = $this->contextOf(dirname($image->dockerfile()));

        $response = $this->endpoint()
            ->timeout(self::BUILD_SECONDS_LIMIT)
            ->withQueryParameters($query)
            ->withBody($context, 'application/x-tar')
            ->post('build')
            ->throw();

        // The build responds with one JSON line per step; a failed step says so in its error field.
        $lines = implode(',', explode("\n", trim($response->body())));

        return BuildStep::collect(json_decode("[{$lines}]", true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * Creates the container under its name without starting it, and returns the id Docker gave it.
     */
    public function createContainer(ContainerStart $start): string
    {
        // Docker's init runs first in the container, so a stop reaches the command and its ended children are reaped.
        $body = [
            'Image' => $start->image,
            'Cmd' => $start->command,
            'Env' => self::joined($start->environment, '='),
            'Labels' => (object) $start->labels,
            'WorkingDir' => $start->workingFolder ?? '',
            'HostConfig' => [
                'Init' => true,
                'ExtraHosts' => self::joined($start->hosts, ':'),
                'Mounts' => array_map(fn (Mount $mount) => $mount->toEngine(), $start->mounts),
            ],
        ];

        $response = $this->containers()
            ->withQueryParameters(['name' => $start->name])
            ->post('create', $body)
            ->throw();

        return (string) $response->json('Id');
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

    public function stopContainer(string $containerId): void
    {
        $this->containers()->post("{$containerId}/stop")->throw();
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
     * Waits until the container's command ends, at most the seconds given, and returns its exit code.
     */
    public function waitForContainer(string $containerId, int $seconds): int
    {
        $response = $this->containers()->timeout($seconds)->post("{$containerId}/wait")->throw();

        return (int) $response->json('StatusCode');
    }

    public function removeContainer(string $containerId): void
    {
        $this->containers()->withQueryParameters(['force' => 'true'])->delete($containerId)->throw();
    }

    /**
     * Prepares a command to run inside the running container, and returns the run's id.
     */
    public function createExec(string $containerId, ExecStart $start): string
    {
        $body = [
            'Cmd' => $start->command,
            'User' => $start->user,
            'WorkingDir' => $start->workingFolder ?? '',
            'AttachStdout' => true,
            'AttachStderr' => true,
        ];

        $response = $this->containers()->post("{$containerId}/exec", $body)->throw();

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
            ->post("{$execId}/start", ['Detach' => false, 'Tty' => false])
            ->buildPromise();

        return new ExecOutput($transfer, $received, $exchange, $execId);
    }

    public function startDetachedExec(string $execId): void
    {
        $this->exec()->post("{$execId}/start", ['Detach' => true, 'Tty' => false])->throw();
    }

    public function inspectExec(string $execId): ExecState
    {
        $response = $this->exec()->get("{$execId}/json")->throw();

        return ExecState::from($response->json());
    }

    /**
     * Each name and its value as one line, such as NAME=value, the way the Engine API takes a list of them.
     *
     * @param  array<string, string>  $values
     * @return list<string>
     */
    private static function joined(array $values, string $separator): array
    {
        return array_map(fn (string $name) => $name.$separator.$values[$name], array_keys($values));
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
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }
}
