<?php

declare(strict_types=1);

return [

    // Where the exact files of every staged release are kept, one folder per digest, out of every agent's reach.
    'releases_folder' => storage_path('app/plugins/releases'),

    // The folder an owner puts a plugin's folder in to import it; a folder anywhere else is refused.
    'imports_folder' => env('JOURNAL_PLUGIN_IMPORTS', storage_path('app/plugins/imports')),

];
