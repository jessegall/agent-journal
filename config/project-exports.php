<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Project exports
    |--------------------------------------------------------------------------
    |
    | The owner asks for a folder of the machine on the Projects page or by hand,
    | one "<id> <host path>" a line in the asked list. The updater checks the list,
    | binds each folder into the agent daemon (.docker/updater/write-project-exports.sh)
    | and copies what it bound into the bound list, or writes why it refused.
    |
    */

    // The folders the agent daemon holds, as the updater bound them.
    'list' => env('PROJECT_EXPORTS_LIST', 'project-exports/bound.list'),

    // The folders the owner asked for, which the updater binds on its next round.
    'asked' => 'project-exports/asked.list',

    'folder_search_directory' => 'project-exports',

    // The folders the journal manages itself, such as a repository's clone, one export id a line: the updater makes each
    // under the installation's project-checkouts and binds it like an asked folder.
    'managed' => 'project-exports/managed.list',

    // Why the updater last refused the asked list; absent while it binds every folder.
    'refusal' => 'project-exports/refusal.txt',

    // The updater's mark on the journal's machine, a random id, and the installation folder's path there: a folder's
    // command checks the mark so it never reports a folder of another computer.
    'machine_id' => 'storage/installation/machine-id',
    'installation_root' => 'storage/installation/root.txt',

    // Where the agent daemon sees each export: this folder, then the export's id.
    'daemon_root' => '/srv/journal/project-exports',

    // The short-lived container that prepares one exported folder and answers a receipt.
    'manager_dockerfile' => base_path('.docker/project-manager/Dockerfile'),

    // How long a preparation may take before it is left pending, to be read back.
    'manager_seconds' => 60,

];
