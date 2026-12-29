<?php

declare(strict_types=1);

return [

    // Where the exact files of every staged release are kept, one folder per digest, on the volume every PHP service
    // shares; agents' containers are given single folders of it, never this one.
    'releases_folder' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads').'/plugin-releases',

    // The folder an owner puts a plugin's folder in to import it; a folder anywhere else is refused.
    'imports_folder' => env('JOURNAL_PLUGIN_IMPORTS', storage_path('app/plugins/imports')),

    // Where the files of a folder on a user's machine wait until the check they were sent for has read them. The
    // agents' Docker mounts them from there, so it is a folder both see under the same path.
    'received_folder' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads').'/plugin-checks',

];
