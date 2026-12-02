<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Project exports
    |--------------------------------------------------------------------------
    |
    | The installation's list of exported project folders, one "<id> <host path>"
    | a line, which .docker/updater/write-project-exports.sh binds into the agent
    | daemon. Only the installation changes it; the journal reads it.
    |
    */

    // The list's path inside the installation folder.
    'list' => env('PROJECT_EXPORTS_LIST', 'project-exports.list'),

    // Where the agent daemon sees each export: this folder, then the export's id.
    'daemon_root' => '/srv/journal/project-exports',

    // The short-lived container that prepares one exported folder and answers a receipt.
    'manager_dockerfile' => base_path('.docker/project-manager/Dockerfile'),

    // How long a preparation may take before it is left pending, to be read back.
    'manager_seconds' => 60,

];
