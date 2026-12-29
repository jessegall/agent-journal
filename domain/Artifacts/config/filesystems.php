<?php

declare(strict_types=1);

return [

    'disks' => [

        // The files of artifacts, each under its digest, once for the whole journal. No container of an agent mounts
        // this folder and no address serves it.
        'artifacts' => [
            'driver' => 'local',
            'root' => env('JOURNAL_ARTIFACTS_ROOT', '/srv/journal/artifacts'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
        ],

    ],

];
