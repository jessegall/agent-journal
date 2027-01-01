<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        // The pictures and files of every written text: <type>/<record>/<id>/<name>, on the uploads volume.
        'texts' => [
            'driver' => 'local',
            'root' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads').'/texts',
            // Readable by the agent containers' own user, which runs under another id than the app. It opens a file by the
            // address a text gives it, and cannot list whose files there are.
            'visibility' => 'public',
            'permissions' => ['dir' => ['public' => 0711]],
            'throw' => true,
        ],
        // The page of each shared record, <copy>/1, on a volume of its own the viewer of shared pages reads. No backup
        // takes it along. The viewer runs as another user, so its files and folders are readable.
        'shared-copies' => [
            'driver' => 'local',
            'root' => env('JOURNAL_SHARED_COPIES_ROOT', '/srv/journal/shared-copies'),
            'visibility' => 'private',
            'permissions' => ['file' => ['private' => 0644], 'dir' => ['private' => 0755]],
            'serve' => false,
            'throw' => true,
        ],
        'process-output' => [
            'driver' => 'local',
            'root' => storage_path('app/process-output'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],
        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [public_path('storage') => storage_path('app/public')],

];
