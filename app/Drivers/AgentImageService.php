<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Docker\Contracts\DockerImage;
use App\Docker\Dtos\DockerfileImage;
use App\Drivers\Contracts\ContainerDriver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;

/**
 * The image an agent runs on: the base agent Dockerfile with the driver's own steps put in at its driver marker line.
 */
final readonly class AgentImageService
{
    /**
     * The line of the base Dockerfile where a driver's own steps go.
     */
    public const string DRIVER_MARKER = '/^# driver$/m';

    public function __construct(
        private FileService $files,
        #[Config('journal.docker.agent_base')]
        private string $base,
    ) {}

    /**
     * Writes the driver's build folder, the base's and the driver's own files and the combined Dockerfile, and returns
     * the image to build.
     */
    public function prepare(ContainerDriver $driver): DockerImage
    {
        $folder = FilePath::in(RootFolder::Temporary, "agent-images/{$driver->name()}");
        $this->files->deleteFolder($folder, Depth::one());
        $this->copyFolderOf($this->base, $folder);
        $this->copyFolderOf($driver->dockerfile(), $folder);

        $dockerfile = $folder->child('Dockerfile');
        $this->files->write($dockerfile, $this->dockerfileOf($driver));

        return new DockerfileImage($driver->name(), $this->files->realPath($dockerfile));
    }

    /**
     * Copies each file of the Dockerfile's code folder into the build folder.
     */
    private function copyFolderOf(string $dockerfile, FilePath $target): void
    {
        $source = dirname($dockerfile);

        foreach ($this->files->codeFolder($this->files->filePathOf("{$source}/*"))->paths() as $file) {
            $this->files->write($target->child($file->name()), $this->files->codeFile($file));
        }
    }

    private function dockerfileOf(ContainerDriver $driver): string
    {
        $driverSteps = trim($this->files->codeFile($this->files->filePathOf($driver->dockerfile())));
        $base = $this->files->codeFile($this->files->filePathOf($this->base));

        return preg_replace_callback(self::DRIVER_MARKER, fn () => $driverSteps, $base);
    }
}
