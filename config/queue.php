<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue supports a variety of backends via a single, unified
    | API, giving you convenient access to each backend using identical
    | syntax for each. The default queue connection is defined below.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'redis'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection options for every queue backend
    | used by your application. An example configuration is provided for
    | each backend supported by Laravel. You're also free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis",
    |          "deferred", "background", "failover", "null"
    |
    */

    'connections' => [

        'sync' => ['driver' => 'sync'],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
            'queue' => env('BEANSTALKD_QUEUE', 'default'),
            'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            // A worker without work waits inside Redis, at most so many seconds, so a job starts the moment it comes in.
            'block_for' => 3,
            // A job or broadcast queued inside a transaction is pushed only once it commits, never for rolled-back
            // work.
            'after_commit' => true,
        ],

        // The turns of agents, which their own workers run as long as they last. A turn is never given to a second worker:
        // the week is only there because Redis needs a time.
        'turns' => [
            'driver' => env('TURN_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'turns',
            'retry_after' => 604800,
            'block_for' => null,
            'after_commit' => true,
        ],

        // Image builds and their checks, on workers of their own so a long build never holds ordinary jobs. A job is
        // given to a second worker only after retry_after, kept above the longest limit of a job: the 3600 seconds of a
        // driver update.
        'images' => [
            'driver' => env('IMAGE_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'images',
            'retry_after' => 3720,
            'block_for' => 3,
            'after_commit' => true,
        ],

        // Long work such as copying or backing up a project and changes sent to other services, on a worker of its own so
        // the short jobs never wait behind it. Its retry_after is above the 10800 seconds work on storage may take.
        'long' => [
            'driver' => env('LONG_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'long',
            'retry_after' => 10920,
            'block_for' => 3,
            'after_commit' => true,
        ],

        // Copies of projects for agents, on three workers of their own, so agents that start together do not wait in one
        // line and none waits behind a backup.
        'copies' => [
            'driver' => env('COPY_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'copies',
            'retry_after' => 10920,
            'block_for' => 3,
            'after_commit' => true,
        ],

        // Checks and dashboards of plugins, on two workers of their own: an edit of each agent can start one, and neither a
        // backup nor a copy of a project waits behind them. A lost one is sent again once its claim ran out.
        'checks' => [
            'driver' => env('CHECK_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'checks',
            'retry_after' => 3720,
            'block_for' => 3,
            'after_commit' => true,
        ],

        // Sign-ins to a driver's account, on a worker of their own so one waits for no image build.
        'signins' => [
            'driver' => env('SIGNIN_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'signins',
            'retry_after' => 1920,
            'block_for' => 3,
            'after_commit' => true,
        ],

        // Starts of demos, on two workers of their own, as each waits for its app to answer. The service that works on it
        // holds the folders a demo is started from.
        'demos' => [
            'driver' => env('DEMO_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'demos',
            'retry_after' => 1920,
            'block_for' => 3,
            'after_commit' => true,
        ],

        // The folders and files an open editor asks for, on two workers of their own: a machine that answers slowly holds up
        // neither a message nor somebody else's editor.
        'files' => [
            'driver' => env('FILES_QUEUE_DRIVER', 'redis'),
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => 'files',
            'retry_after' => 180,
            'block_for' => 3,
            'after_commit' => true,
        ],

        'deferred' => ['driver' => 'deferred'],

        'background' => ['driver' => 'background'],

        'failover' => [
            'driver' => 'failover',
            'connections' => ['redis', 'deferred'],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database and table that store job
    | batching information. These options can be updated to any database
    | connection and table which has been defined by your application.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control how and where failed jobs are stored. Laravel ships with
    | support for storing failed jobs in a simple file or in a database. Each
    | service has files of its own, so they share the database.
    |
    | Supported drivers: "database-uuids", "dynamodb", "file", "null"
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'failed_jobs',
    ],

];
