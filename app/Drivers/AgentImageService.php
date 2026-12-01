<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Docker\Contracts\DockerImage;
use App\Docker\Values\DockerfileImage;
use App\Drivers\Contracts\AgentDriver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * The image an agent runs on: the base agent Dockerfile with the driver's own steps put in at its driver marker line.
 */
final readonly class AgentImageService
{
    private const string DRIVER_MARKER = '/^# driver$/m';

    public function __construct(
        private Filesystem $files,
        #[Config('journal.docker.agent_base')]
        private string $base,
        #[Config('journal.docker.agent_builds')]
        private string $builds,
    ) {}

    /**
     * Writes the driver's build folder, the base's and the driver's own files and the combined Dockerfile, and returns
     * the image to build.
     */
    public function prepare(AgentDriver $driver): DockerImage
    {
        $folder = "{$this->builds}/{$driver->name()}";
        $this->files->deleteDirectory($folder);
        $this->files->copyDirectory(dirname($this->base), $folder);
        $this->files->copyDirectory(dirname($driver->dockerfile()), $folder);
        $this->files->put("{$folder}/Dockerfile", $this->dockerfileOf($driver));

        return new DockerfileImage($driver->name(), "{$folder}/Dockerfile");
    }

    private function dockerfileOf(AgentDriver $driver): string
    {
        $driverSteps = trim($this->files->get($driver->dockerfile()));

        return preg_replace_callback(self::DRIVER_MARKER, fn () => $driverSteps, $this->files->get($this->base));
    }
}
