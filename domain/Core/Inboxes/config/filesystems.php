<?php

declare(strict_types=1);

return [

    'disks' => [

        // Every file given in an inbox, on the uploads volume: inboxes/<inbox>/<id>/<name> and shared/<id>/<name>.
        'uploads' => [
            'driver' => 'local',
            'root' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads'),
            // Readable by the agent containers' own user, which runs under another id than the app.
            'visibility' => 'public',
            'throw' => true,
        ],

    ],

];
