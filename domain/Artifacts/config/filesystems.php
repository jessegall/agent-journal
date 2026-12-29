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

        // The frozen copies links show, one folder a copy, which only the journal writes.
        'artifact-releases' => [
            'driver' => 'local',
            'root' => env('JOURNAL_ARTIFACT_RELEASES_ROOT', '/srv/journal/artifact-releases'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
        ],

        // What a still writer's container reads and writes, one folder a run, at the path the agents' Docker knows too.
        'artifact-work' => [
            'driver' => 'local',
            'root' => env('JOURNAL_ARTIFACT_WORK_ROOT', '/srv/journal/artifact-work'),
            'serve' => false,
            'throw' => true,
        ],

    ],

];
