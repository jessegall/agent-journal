<?php

declare(strict_types=1);

/*
 * Waits for jobs of some lines and runs workers for each while it has any. The application says once what the lines
 * are, in a program that ends again; this one loads no class of it, so quiet lines hold little memory:
 *   php -d opcache.enable_cli=0 .docker/app/watch-line.php <line...>
 */

/**
 * How long it waits for a job at a time while no worker runs, in seconds; a delayed job is seen after that.
 */
const WAIT_SECONDS = 5;

/**
 * The same while a worker runs, so one that has to stop hears it soon and a line gets its next worker soon.
 */
const BUSY_WAIT_SECONDS = 1;

$root = dirname(__DIR__, 2);

/**
 * What the application says of the lines: the queues and the workers of each, and the Redis they are on.
 */
function read_settings(string $root, array $lines): array
{
    $command = ['php', 'artisan', 'journal:print-line', ...$lines];
    $printer = proc_open($command, [1 => ['pipe', 'w'], 2 => STDERR], $pipes, $root);
    $printed = stream_get_contents($pipes[1]);

    if (proc_close($printer) !== 0) {
        exit(1);
    }

    return json_decode($printed, true, flags: JSON_THROW_ON_ERROR);
}

/**
 * The connection to Redis that the queues are on, with the prefix of its keys.
 */
function connect_redis(array $server): Redis
{
    $redis = new Redis();

    $redis->connect($server['host'], $server['port'], 5, null, 0, WAIT_SECONDS + 10);

    if ($server['password'] !== '') {
        $redis->auth($server['username'] === '' ? $server['password'] : [$server['username'], $server['password']]);
    }

    $redis->select($server['database']);
    $redis->setOption(Redis::OPT_PREFIX, $server['prefix']);

    return $redis;
}

/**
 * How many jobs of the line wait to run now, with those that were delayed or left by a lost worker until now.
 */
function count_waiting(Redis $redis, array $line): int
{
    $waiting = 0;

    foreach ($line['queues'] as $queue) {
        $waiting += $redis->lLen("queues:{$queue}")
            + $redis->zCount("queues:{$queue}:delayed", '-inf', (string) time())
            + $redis->zCount("queues:{$queue}:reserved", '-inf', (string) time());
    }

    return $waiting;
}

/**
 * How many running workers of the line have no job yet, as one that still starts.
 */
function count_free(Redis $redis, array $line, int $running): int
{
    $taken = 0;

    foreach ($line['queues'] as $queue) {
        $taken += $redis->zCount("queues:{$queue}:reserved", (string) time(), '+inf');
    }

    return max(0, $running - $taken);
}

/**
 * The keys Laravel sets a token in for each job of the line; of several that wait for one, only one gets it.
 */
function tokens_of(array $line): array
{
    return array_map(static fn (string $queue): string => "queues:{$queue}:notify", $line['queues']);
}

/**
 * The lines that need one more worker now, by their place. Without one it waits for the next job of the lines that have
 * no worker, as a line with a worker is looked at again soon.
 */
function lines_to_serve(Redis $redis, array $lines, array $workers): array
{
    $serve = [];
    $tokens = [];
    $seconds = array_filter($workers) === [] ? WAIT_SECONDS : BUSY_WAIT_SECONDS;

    foreach ($lines as $place => $line) {
        $running = count($workers[$place]);

        if ($running === 0) {
            $tokens += array_fill_keys(tokens_of($line), $place);
        }

        if ($running >= $line['workers']) {
            continue;
        }

        if (count_waiting($redis, $line) > count_free($redis, $line, $running)) {
            $serve[] = $place;
        }
    }

    if ($serve !== []) {
        return $serve;
    }

    if ($tokens === []) {
        sleep(BUSY_WAIT_SECONDS);

        return [];
    }

    $token = $redis->blPop(array_keys($tokens), $seconds);

    // Redis names the key with its prefix.
    foreach ($tokens as $key => $place) {
        if (is_array($token) && $token !== [] && str_ends_with($token[0], $key)) {
            return [$place];
        }
    }

    return [];
}

/**
 * The workers that still run.
 */
function running_among(array $workers): array
{
    return array_values(array_filter($workers, static fn ($worker): bool => proc_get_status($worker)['running']));
}

/**
 * Notes that the program is well, for the health check of its container.
 */
function touch_heartbeat(): void
{
    $path = getenv('JOURNAL_WORKER_HEARTBEAT');

    if ($path !== false && $path !== '') {
        is_dir(dirname($path)) || mkdir(dirname($path), 0777, true);
        touch($path);
    }
}

$settings = read_settings($root, array_slice($argv, 1));
$lines = $settings['lines'];
$workers = array_fill(0, count($lines), []);
$isStopping = false;
$redis = null;

// The heartbeat is that of this program, so a worker gets none.
$environment = array_diff_key(getenv(), ['JOURNAL_WORKER_HEARTBEAT' => true]);

pcntl_async_signals(true);

$stop = static function () use (&$isStopping): void {
    $isStopping = true;
};

pcntl_signal(SIGTERM, $stop);
pcntl_signal(SIGINT, $stop);

while (! $isStopping) {
    touch_heartbeat();

    $workers = array_map(running_among(...), $workers);

    try {
        $redis ??= connect_redis($settings);
        $serve = lines_to_serve($redis, $lines, $workers);
    } catch (RedisException $failure) {
        fwrite(STDERR, "Redis does not answer: {$failure->getMessage()}\n");

        $redis = null;
        $serve = [];
        sleep(BUSY_WAIT_SECONDS);
    }

    foreach ($isStopping ? [] : $serve as $place) {
        $workers[$place][] = proc_open($lines[$place]['command'], [STDIN, STDOUT, STDERR], $pipes, $root, $environment);
    }
}

// A worker that is told to stop ends the job it has first.
foreach (array_merge(...$workers) as $worker) {
    proc_terminate($worker, SIGTERM);
}

while (array_filter($workers = array_map(running_among(...), $workers)) !== []) {
    touch_heartbeat();
    sleep(BUSY_WAIT_SECONDS);
}
