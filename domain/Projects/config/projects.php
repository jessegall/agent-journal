<?php

declare(strict_types=1);

return [

    // The installation's projects folder on the user's machine, where the link script copies a linked project; none
    // when the installation names no such folder.
    'host_folder' => env('JOURNAL_PROJECTS_FOLDER'),

    // Whether a project may use a folder of the server; off where agents reach projects only through volumes, such as
    // on a cluster.
    'host_folders' => env('JOURNAL_HOST_FOLDERS', 'yes') === 'yes',

    // Where each project folder's own Docker keeps its images, volumes and socket inside the agents' Docker.
    'docker_root' => '/srv/journal/project-docker',

    // Where the agents' Docker keeps the encrypted backups: the installation's backups/projects folder, or the folder
    // JOURNAL_BACKUPS_FOLDER names on another disk.
    'backups_folder' => '/srv/journal/backups/projects',

    // Where the files of a transfer wait until they are put in a project: on the uploads volume, which the app and the
    // agents' Docker see at one path.
    'transfers_folder' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads').'/transfers',
    'bundles_folder' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads').'/bundles',

    // The bytes the disk must have free before the journal makes a volume for a project.
    'volume_bytes' => (int) env('JOURNAL_PROJECT_VOLUME_BYTES', 1024 ** 3),

    // The files the journal asks scripts/folder-access.sh through for a folder of the host, one request.<grant> in the
    // requests folder for each, and reads what it did; the
    // agents' Docker sees each folder under daemon_root.
    'folder_access' => [
        'requests' => 'project-exports',
        'list' => env('PROJECT_EXPORTS_LIST', 'project-exports/bound.list'),
        'refusal' => 'project-exports/refusal.txt',
        'status' => 'project-exports/status',
        'daemon_root' => '/srv/journal/project-exports',
    ],

];
