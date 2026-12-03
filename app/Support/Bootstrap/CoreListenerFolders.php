<?php

declare(strict_types=1);

namespace App\Support\Bootstrap;

use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Dtos\FolderEntry;
use App\Support\Files\Enums\Place;
use App\Support\ProjectCode;

/**
 * Core's Listeners folders, one in each subject of app (app/<Subject>/Listeners), for the checked listener provider to
 * discover.
 */
final readonly class CoreListenerFolders
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $code = ProjectCode::ofProcess();
        $folders = $code->folder(FilePath::in(Place::Project, 'app/*/Listeners'));

        $entries = array_filter(iterator_to_array($folders, false), fn (FolderEntry $entry) => $entry->isFolder());

        return array_values(array_map(fn (FolderEntry $entry) => $code->realPathOf($entry->path), $entries));
    }
}
