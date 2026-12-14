<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Project exports
    |--------------------------------------------------------------------------
    |
    | The host supervisor applies only approved project grants. The request
    | files also carry pending choices that need host approval.
    |
    */

    // The folders already bound into the contained daemon.
    'list' => env('PROJECT_EXPORTS_LIST', 'project-exports/bound.list'),

    // Folders requested for host approval.
    'asked' => 'project-exports/asked.list',

    // Managed export requests, listed by ID.
    'managed' => 'project-exports/managed.list',

    // The latest refusal for a project export request.
    'refusal' => 'project-exports/refusal.txt',

    // What scripts/folder-access.sh is doing now: waiting while agents run.
    'status' => 'project-exports/status',

    // The installation ID and checkout path on the host. A folder
    // command checks the mark so it never reports a folder of another machine.
    'machine_id' => 'storage/installation/machine-id',
    'installation_root' => 'storage/installation/root.txt',

    // Where the agent daemon sees each export: this folder, then the export's id.
    'daemon_root' => '/srv/journal/project-exports',

];
