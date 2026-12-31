<?php

declare(strict_types=1);

return [

    'disks' => [

        // What the browser's container reads and writes, one folder a run, at the path the agents' Docker knows too.
        'screenshot-work' => [
            'driver' => 'local',
            'root' => env('JOURNAL_SCREENSHOT_WORK_ROOT', '/srv/journal/artifact-work/screenshots'),
            'serve' => false,
            'throw' => true,
        ],

    ],

];
