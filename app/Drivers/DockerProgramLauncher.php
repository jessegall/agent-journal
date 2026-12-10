<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\ProgramStart;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Runs a provider's program in an agent container of its own: socat serves the program's input and output on a socket
 * in a folder the journal shares with the container, and the connection talks to it line by line.
 */
final readonly class DockerProgramLauncher implements ProgramLauncher
{
    private const array COMMAND = [
        'socat',
        'UNIX-LISTEN:'.Mount::DRIVER_STDIO_FOLDER.'/stdio.sock,unlink-early,mode=0666',
        'EXEC:/usr/local/bin/journal-provider',
    ];

    private const string CONTAINER_PREFIX = 'journal-run-';

    public function __construct(
        private DockerService $docker,
        private AgentImages $images,
        private Filesystem $files,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $stdioRoot,
    ) {}

    public function launch(ProgramStart $start): ProgramConnection
    {
        $image = $this->images->imageFor($start->program);
        $this->docker->buildImage($image);

        $launchId = strtolower((string) Str::ulid());
        $folder = "{$this->stdioRoot}/{$launchId}";
        $argv = json_encode([$start->program, ...$start->arguments], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $this->files->ensureDirectoryExists($folder);
        $this->files->put("{$folder}/argv.json", $argv);

        $mount = new Mount($folder, Mount::DRIVER_STDIO_FOLDER, false);
        $containerStart = new ContainerStart(
            image: $image->name(),
            name: self::CONTAINER_PREFIX.$launchId,
            command: self::COMMAND,
            mounts: [$mount],
            workingFolder: $start->workingDirectory,
        );
        $container = $this->docker->startContainer($containerStart);

        return new SocketConnection("{$folder}/stdio.sock", $this->docker, $container->id);
    }
}
