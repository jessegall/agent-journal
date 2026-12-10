<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Dtos\DockerfileImage;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;

/**
 * The image an agent runs on: the base agent Dockerfile with the driver's own steps put in at its driver marker line.
 *
 * @deprecated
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
     * the image to build. The folder is named by what it holds, so builds of the same files share it and none deletes
     * what another is building from.
     */
    public function prepare(ContainerDriver $driver): DockerImage
    {
        $contents = $this->contentsOf($driver);
        $folder = FilePath::in(RootFolder::Temporary, "agent-images/{$driver->name()}/{$this->digestOf($contents)}");

        foreach ($contents as $name => $bytes) {
            $this->files->write($folder->child($name), $bytes);
        }

        return new DockerfileImage($driver->name(), $this->files->realPath($folder->child('Dockerfile')));
    }

    /**
     * The build folder's files by name: the base's, the driver's own and the combined Dockerfile.
     *
     * @return array<string, string>
     */
    private function contentsOf(ContainerDriver $driver): array
    {
        return [
            ...$this->filesBeside($this->base),
            ...$this->filesBeside($driver->dockerfile()),
            'Dockerfile' => $this->dockerfileOf($driver),
        ];
    }

    /**
     * Each file of the Dockerfile's code folder, by its name.
     *
     * @return array<string, string>
     */
    private function filesBeside(string $dockerfile): array
    {
        $source = dirname($dockerfile);
        $contents = [];

        foreach ($this->files->codeFolder($this->files->filePathOf("{$source}/*"))->paths() as $file) {
            $contents[$file->name()] = $this->files->codeFile($file);
        }

        return $contents;
    }

    /**
     * A digest of the build folder's file names and contents.
     *
     * @param  array<string, string>  $contents
     */
    private function digestOf(array $contents): string
    {
        $lines = [];

        foreach ($contents as $name => $bytes) {
            $lines[] = $name.' '.hash('sha256', $bytes);
        }

        return hash('sha256', implode("\n", $lines));
    }

    private function dockerfileOf(ContainerDriver $driver): string
    {
        $driverSteps = trim($this->files->codeFile($this->files->filePathOf($driver->dockerfile())));
        $base = $this->files->codeFile($this->files->filePathOf($this->base));

        return preg_replace_callback(self::DRIVER_MARKER, fn () => $driverSteps, $base);
    }
}
