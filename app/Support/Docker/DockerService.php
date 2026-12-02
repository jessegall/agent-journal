<?php

declare(strict_types=1);

namespace App\Support\Docker;

use App\Support\Docker\Contracts\DockerImage;
use App\Support\Docker\Contracts\DockerService as DockerServiceContract;
use App\Support\Docker\Data\BuildStepData;
use App\Support\Docker\Data\Container;
use App\Support\Docker\Data\ContainerStart;
use App\Support\Docker\Data\ContainerStateData;
use App\Support\Docker\Data\ExecStart;
use App\Support\Docker\Data\ExecStateData;
use App\Support\Docker\Data\Mount;
use App\Support\Docker\Exceptions\ExecStreamFailed;
use App\Support\Docker\Exceptions\ImageBuildFailed;
use App\Support\Docker\Exceptions\MountsRefused;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Data\FilePath;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use PharData;

/**
 * Docker through its Engine API, on the socket of the agent daemon.
 */
final readonly class DockerService implements DockerServiceContract
{
    /**
     * The longest a build may take: a first build downloads its base image and packages.
     */
    private const int BUILD_SECONDS_LIMIT = 900;

    /**
     * The longest the socket may take to answer an attach.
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

    public function buildImage(DockerImage $image): void
    {
        $answer = $this->engine()
            ->timeout(self::BUILD_SECONDS_LIMIT)
            ->withQueryParameters(['t' => $image->name(), 'dockerfile' => basename($image->dockerfile())])
            ->withBody($this->contextOf(dirname($image->dockerfile())), 'application/x-tar')
            ->post('/build')
            ->throw();

        // The build answers with one JSON line per step; a failed step says so in its error field.
        $lines = implode(',', explode("\n", trim($answer->body())));
        $steps = BuildStepData::collect(json_decode("[{$lines}]", true, flags: JSON_THROW_ON_ERROR));

        foreach ($steps as $step) {
            if ($step->error !== null) {
                throw ImageBuildFailed::of($image->name(), $step->error);
            }
        }
    }

    public function startContainer(ContainerStart $start): Container
    {
        // Docker's init runs first in the container, so a stop reaches the command and its finished children are reaped.
        $created = $this->engine()
            ->withQueryParameters(['name' => $start->name])
            ->post('/containers/create', [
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
            ])
            ->throw();

        $container = new Container($created->json('Id'), $start->name);
        $this->assertMountsAsAsked($container, $start->mounts);

        $this->engine()->post("/containers/{$container->id}/start")->throw();

        return $container;
    }

    public function findNamed(string $name): Container|null
    {
        $found = $this->engine()->get("/containers/{$name}/json");

        if ($found->notFound()) {
            return null;
        }

        return new Container($found->throw()->json('Id'), $name);
    }

    public function isRunning(string $containerId): bool
    {
        return $this->engine()->get("/containers/{$containerId}/json")->throw()->json('State.Running') === true;
    }

    public function stopContainer(string $containerId): void
    {
        $this->engine()->post("/containers/{$containerId}/stop")->throw();
    }

    public function outputOf(string $containerId): string
    {
        return $this->engine()->get("/containers/{$containerId}/logs", ['stdout' => 1, 'stderr' => 1])->throw()->body();
    }

    public function waitForExit(string $containerId, int $seconds): int
    {
        return (int) $this->engine()->timeout($seconds)->post("/containers/{$containerId}/wait")->throw()->json('StatusCode');
    }

    public function exitCodeOf(string $containerId): int|null
    {
        $inspection = $this->engine()->get("/containers/{$containerId}/json")->throw();
        $state = ContainerStateData::from($inspection->json('State'));

        if ($state->isRunning) {
            return null;
        }

        return $state->exitCode;
    }

    public function createExec(string $containerId, ExecStart $start): string
    {
        return (string) $this->engine()->post("/containers/{$containerId}/exec", [
            'Cmd' => $start->command,
            'User' => $start->user,
            'WorkingDir' => $start->workingFolder ?? '',
            'AttachStdout' => true,
            'AttachStderr' => true,
        ])->throw()->json('Id');
    }

    /**
     * The HTTP client cannot stream over the socket, so the start is written to the socket itself and Docker hands the
     * connection over to the run's raw output.
     *
     * @throws ExecStreamFailed
     */
    public function streamExec(string $execId): ExecOutput
    {
        $address = "unix://{$this->socket}";
        $connection = stream_socket_client($address, $errorCode, $errorText, self::ATTACH_SECONDS_LIMIT);

        if ($connection === false) {
            throw ExecStreamFailed::unreachable($this->socket, "{$errorCode} {$errorText}");
        }

        $body = json_encode(['Detach' => false, 'Tty' => false], JSON_THROW_ON_ERROR);

        fwrite($connection, implode("\r\n", [
            "POST /exec/{$execId}/start HTTP/1.1",
            'Host: docker',
            'Content-Type: application/json',
            'Connection: Upgrade',
            'Upgrade: tcp',
            'Content-Length: '.strlen($body),
            '',
            $body,
        ]));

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

    public function runDetachedExec(string $execId): void
    {
        $this->engine()->post("/exec/{$execId}/start", ['Detach' => true, 'Tty' => false])->throw();
    }

    public function execState(string $execId): ExecStateData
    {
        return ExecStateData::from($this->engine()->get("/exec/{$execId}/json")->throw()->json());
    }

    public function removeContainer(string $containerId): void
    {
        $this->engine()->withQueryParameters(['force' => 'true'])->delete("/containers/{$containerId}")->throw();
    }

    /**
     * Compares the mounts Docker made with the ones asked for before the container starts; a missing or unexpected one
     * removes the container, so a command never runs with a folder it was not given or without one it was.
     *
     * @param  list<Mount>  $asked
     *
     * @throws MountsRefused
     */
    private function assertMountsAsAsked(Container $container, array $asked): void
    {
        $reported = $this->engine()->get("/containers/{$container->id}/json")->throw()->json('Mounts') ?? [];
        $isEveryAskedMade = array_all($asked, fn (Mount $mount) => array_any($reported, $mount->isReportedAs(...)));

        if (count($reported) !== count($asked) || ! $isEveryAskedMade) {
            $this->removeContainer($container->id);

            throw MountsRefused::forContainer($container->name);
        }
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
