<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Dtos\Mount;
use App\Engine\Projects\Contracts\FolderSnapshotReader;
use App\Engine\Projects\Dtos\FolderSnapshot;
use Override;

/**
 * Reads what a folder or volume holds through a short-lived container that sees it read only.
 */
final readonly class DockerFolderSnapshotReader implements FolderSnapshotReader
{
    public function __construct(private CheckoutFileRunner $runner) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function snapshotOf(string $source): FolderSnapshot
    {
        $mount = Mount::readOnly($source, CheckoutFileRunner::CHECKOUT_FOLDER);

        return $this->runner->run([$mount], ['MODE' => 'contents'])->folderSnapshot();
    }
}
