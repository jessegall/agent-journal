<?php

declare(strict_types=1);

namespace App\Support\Bootstrap;

use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Dtos\FolderEntry;
use App\Support\Files\Enums\RootFolder;
use App\Support\ProjectCode;

/**
 * Core's Listeners folders, one in each subject of app (app/<Subject>/Listeners), for the checked listener provider to
 * discover.
 *
 * @deprecated
 */
final readonly class CoreListenerFolderList
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $code = ProjectCode::current();
        $folders = $code->folder(FilePath::in(RootFolder::Project, 'app/*/Listeners'));

        $entries = iterator_to_array($folders, false);
        $listenerFolders = array_filter($entries, fn (FolderEntry $entry) => $entry->isFolder());
        $paths = array_map(fn (FolderEntry $entry) => $code->realPathOf($entry->path), $listenerFolders);

        return array_values($paths);
    }
}
