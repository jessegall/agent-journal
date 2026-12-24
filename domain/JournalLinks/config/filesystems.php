<?php

declare(strict_types=1);

return [

    'disks' => [

        // Files of another journal that wait for the message they belong to: <link>/<id over there>.
        'link-files' => [
            'driver' => 'local',
            'root' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads').'/link-files',
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
        ],

    ],

];
