<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files;

use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\RootFolderPathReader;

/**
 * The folders the file funnel never enters: the project's closed folders, and the root of every private root folder as
 * seen from any other root folder.
 *
 * @deprecated
 */
final readonly class ClosedFolderList
{
    public function __construct(private RootFolderPathReader $roots) {}

    public function assertNotClosed(FilePath $file): void
    {
        foreach ($this->closedIn($file->rootFolder) as $folder) {
            if ($this->isInClosedFolder($file, $folder)) {
                throw FolderClosed::at($folder);
            }
        }
    }

    /**
     * The closed folders of a root folder, each relative to its root.
     *
     * @return list<string>
     */
    public function closedIn(RootFolder $rootFolder): array
    {
        $folders = $rootFolder->closedFolders();
        $root = $this->roots->root($rootFolder);

        foreach ($this->roots->available() as $other) {
            $otherRoot = $this->roots->root($other);

            if ($this->isNestedPrivateFolder($other, $rootFolder, $otherRoot, $root)) {
                $folders[] = substr($otherRoot, strlen($root) + 1);
            }
        }

        return $folders;
    }

    private function isInClosedFolder(FilePath $file, string $folder): bool
    {
        return $file->relative === $folder || str_starts_with($file->relative, "{$folder}/");
    }

    private function isNestedPrivateFolder(
        RootFolder $other,
        RootFolder $rootFolder,
        string $otherRoot,
        string $root,
    ): bool {
        return $other !== $rootFolder && $other->isPrivate() && str_starts_with($otherRoot, "{$root}/");
    }
}
