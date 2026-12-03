<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Contracts\DockerImage;
use App\Docker\Data\BuildStepData;
use App\Docker\Data\ContainerInspectionData;
use App\Docker\Data\ContainerStart;
use App\Docker\Data\ExecStart;
use App\Docker\Data\ExecStateData;
use App\Docker\Data\Mount;
use App\Docker\Exceptions\ExecStreamFailed;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Data\FilePath;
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
     * The longest the socket may take to accept an attach.
     */
    private const int ATTACH_SECONDS_LIMIT = 10;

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
     * @return array<int, BuildStepData>
     */
    public function buildImage(DockerImage $image): array
    {
        $query = [
            't' => $image->name(),
            'dockerfile' => basename($image->dockerfile()),
        ];

        $context = $this->contextOf(dirname($image->dockerfile()));

        $response = $this->engine()
            ->timeout(self::BUILD_SECONDS_LIMIT)
            ->withQueryParameters($query)
            ->withBody($context, 'application/x-tar')
            ->post('/build')
            ->throw();

        // The build responds with one JSON line per step; a failed step says so in its error field.
        $lines = implode(',', explode("\n", trim($response->body())));

        return BuildStepData::collect(json_decode("[{$lines}]", true, flags: JSON_THROW_ON_ERROR));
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

        $response = $this->engine()
            ->withQueryParameters(['name' => $start->name])
            ->post('/containers/create', $body)
            ->throw();

        return (string) $response->json('Id');
    }

    public function startContainer(string $containerId): void
    {
        $this->engine()->post("/containers/{$containerId}/start")->throw();
    }

    public function inspectContainer(string $containerId): ContainerInspectionData
    {
        $response = $this->engine()->get("/containers/{$containerId}/json")->throw();

        return ContainerInspectionData::from($response->json());
    }

    /**
     * The container under the name, running or not, if Docker holds one.
     */
    public function findContainer(string $name): ContainerInspectionData|null
    {
        $response = $this->engine()->get("/containers/{$name}/json");

        if ($response->notFound()) {
            return null;
        }

        return ContainerInspectionData::from($response->throw()->json());
    }

    public function stopContainer(string $containerId): void
    {
        $this->engine()->post("/containers/{$containerId}/stop")->throw();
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

        return $this->engine()->get("/containers/{$containerId}/logs", $query)->throw()->body();
    }

    /**
     * Waits until the container's command ends, at most the seconds given, and returns its exit code.
     */
    public function waitForContainer(string $containerId, int $seconds): int
    {
        $response = $this->engine()->timeout($seconds)->post("/containers/{$containerId}/wait")->throw();

        return (int) $response->json('StatusCode');
    }

    public function removeContainer(string $containerId): void
    {
        $this->engine()->withQueryParameters(['force' => 'true'])->delete("/containers/{$containerId}")->throw();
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

        $response = $this->engine()->post("/containers/{$containerId}/exec", $body)->throw();

        return (string) $response->json('Id');
    }

    /**
     * The HTTP client cannot stream over the socket, so the start is written to the socket itself and Docker hands the
     * connection over to the run's raw output.
     *
     * @throws ExecStreamFailed
     */
    public function attachExec(string $execId): ExecOutput
    {
        $address = "unix://{$this->socket}";
        $connection = stream_socket_client($address, $errorCode, $errorText, self::ATTACH_SECONDS_LIMIT);

        if ($connection === false) {
            throw ExecStreamFailed::unreachable($this->socket, "{$errorCode} {$errorText}");
        }

        $body = json_encode(['Detach' => false, 'Tty' => false], JSON_THROW_ON_ERROR);

        $request = implode("\r\n", [
            "POST /exec/{$execId}/start HTTP/1.1",
            'Host: docker',
            'Content-Type: application/json',
            'Connection: Upgrade',
            'Upgrade: tcp',
            'Content-Length: '.strlen($body),
            '',
            $body,
        ]);

        fwrite($connection, $request);

        $status = (string) fgets($connection);

        if (! str_contains($status, ' 101 ') && ! str_contains($status, ' 200 ')) {
            throw ExecStreamFailed::refused($execId, trim($status));
        }

        while (! in_array(fgets($connection), ["\r\n", false], true)) {
            continue;
        }

        stream_set_timeout($connection, self::READ_WAIT_SECOND_LIMIT);

        return new ExecOutput($connection, $execId);
    }

    public function startDetachedExec(string $execId): void
    {
        $this->engine()->post("/exec/{$execId}/start", ['Detach' => true, 'Tty' => false])->throw();
    }

    public function inspectExec(string $execId): ExecStateData
    {
        $response = $this->engine()->get("/exec/{$execId}/json")->throw();

        return ExecStateData::from($response->json());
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

    private function engine(): PendingRequest
    {
        return $this->http
            ->baseUrl('http://docker')
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }
}
