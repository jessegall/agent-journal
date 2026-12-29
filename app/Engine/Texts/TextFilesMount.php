<?php

declare(strict_types=1);

namespace App\Engine\Texts;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Contracts\ContainerExtension;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Files\FolderMaker;
use Override;

/**
 * Gives an agent's container the pictures and files of the texts it reads, at the address the text names them by.
 */
final readonly class TextFilesMount implements ContainerExtension
{
    public function __construct(private TextFileDisk $files, private FolderMaker $folders) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extend(ContainerStart $container, DriverProcessOptions $start): ContainerStart
    {
        $disk = $this->files->disk();

        // Making a folder that is there gives it the rights of the disk, also one from before those held.
        foreach (['.', ...$disk->directories()] as $folder) {
            $this->folders->make($disk, $folder);
        }

        return $container->withMount(Mount::readOnly(rtrim($disk->path('.'), '/.'), TextFileDisk::ADDRESS));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareTurn(DriverProcessOptions $start, string $containerId): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function beforeRemoval(string $containerId): void {}
}
