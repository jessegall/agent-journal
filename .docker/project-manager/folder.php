<?php

declare(strict_types=1);

/*
 * What both manager scripts share: where the exported folder is mounted, its identity and the check of its marker.
 */

define('ROOT', getenv('EXPORT_ROOT') ?: '/export');
const MARKER_FOLDER = ROOT.'/.journal';
const MARKER_FILE = MARKER_FOLDER.'/folder.json';

function identityOfRoot(): string
{
    if (! file_exists(ROOT) && ! is_link(ROOT)) {
        throw new RuntimeException('export_missing');
    }

    if (is_link(ROOT) || ! is_dir(ROOT)) {
        throw new RuntimeException('export_not_a_folder');
    }

    $root = lstat(ROOT);

    return $root['dev'].':'.$root['ino'];
}

function checkMarker(string $folderId): void
{
    if (is_link(MARKER_FOLDER) || is_link(MARKER_FILE)) {
        throw new RuntimeException('marker_folder_not_a_folder');
    }

    if (! is_file(MARKER_FILE)) {
        throw new RuntimeException('marker_missing');
    }

    $marker = json_decode((string) file_get_contents(MARKER_FILE), true);

    if (! is_array($marker)) {
        throw new RuntimeException('marker_unreadable');
    }

    if (($marker['folder'] ?? null) !== $folderId) {
        throw new RuntimeException('marker_of_another_folder');
    }
}
