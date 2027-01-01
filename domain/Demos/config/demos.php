<?php

declare(strict_types=1);

return [

    // Where each run's relay makes its socket, a folder of the drivers' volume that the demo proxy alone mounts.
    'sockets_folder' => '/srv/journal/driver-stdio/demo-sockets',

    // Where the saved commit of each demo is kept, on the uploads volume, which the agents' Docker sees too.
    'sources_folder' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads').'/demos',

    // False where the journal has no proxy in front of demos, as in a cluster.
    'is_available' => (bool) env('JOURNAL_DEMOS', true),

];
