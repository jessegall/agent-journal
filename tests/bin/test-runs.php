<?php

declare(strict_types=1);

require_once __DIR__.'/worktree-databases.php';

// The workers a run starts when its --processes names none: room is left for the containers beside it.
const DEFAULT_PROCESSES = 8;

// The tests one worker takes before the run starts another.
const TESTS_PER_PROCESS = 25;

// The runner that fails a crashed worker's tests and goes on; a worker restarts after this many tests, so a crash loses
// the results of at most so many.
const PARALLEL_RUNNER_OPTIONS = [
    '--runner=Tests\Support\Parallel\CrashTolerantParallelRunner',
    '--max-batch-size=100',
];

/**
 * Runs a command in the given environment: its output answered when kept, otherwise shown as it comes and its exit
 * code answered.
 *
 * @param  list<string>  $command
 * @param  array<string, string>  $environment
 */
function run(array $command, array $environment, string $root, bool $shouldKeepOutput): string
{
    $streams = $shouldKeepOutput ? [
        1 => [
            'pipe',
            'w',
        ],
        2 => STDERR,
    ] : [
        1 => STDOUT,
        2 => STDERR,
    ];

    $process = proc_open($command, $streams, $pipes, $root, $environment);

    if (! is_resource($process)) {
        fwrite(STDERR, 'Could not start: '.implode(' ', $command)."\n");

        exit(2);
    }

    $output = $shouldKeepOutput ? (string) stream_get_contents($pipes[1]) : '';
    $exitCode = proc_close($process);

    if ($shouldKeepOutput) {
        return $output;
    }

    return (string) $exitCode;
}

/**
 * The project's phpunit.xml with one test suite of the chosen folders and test files, so ParaTest runs them in
 * parallel as it runs the whole suite; every path is written in full, since the copy lies outside the project.
 *
 * @param  list<string>  $paths
 */
function configurationFor(string $root, array $paths): string
{
    $configuration = (string) file_get_contents("{$root}/phpunit.xml");

    if ($paths !== []) {
        $folders = implode(
            '',
            array_map(fn (string $path) => is_file("{$root}/{$path}")
                ? "            <file>{$root}/{$path}</file>\n"
                : "            <directory>{$root}/{$path}</directory>\n", $paths),
        );

        $configuration = (string) preg_replace(
            '#<testsuites>.*</testsuites>#s',
            <<<TEXT
            <testsuites>
                    <testsuite name="Affected">
            {$folders}        </testsuite>
                </testsuites>
            TEXT,
            $configuration,
        );

        // The paths are the whole run: the default suites phpunit.xml names would leave the Affected suite out.
        $configuration = (string) preg_replace('# defaultTestSuite="[^"]*"#', '', $configuration);
    }

    $configuration = str_replace(
        [
            '"vendor/',
            '"storage/',
            '"tests/bootstrap.php"',
            '<directory>app</directory>',
            '<directory>domain</directory>',
            '<directory>tests/',
        ],
        [
            "\"{$root}/vendor/",
            "\"{$root}/storage/",
            "\"{$root}/tests/bootstrap.php\"",
            "<directory>{$root}/app</directory>",
            "<directory>{$root}/domain</directory>",
            "<directory>{$root}/tests/",
        ],
        $configuration,
    );

    $configuration = str_replace('<directory>domain/', "<directory>{$root}/domain/", $configuration);
    $path = tempnam(sys_get_temp_dir(), 'affected-phpunit-').'.xml';

    file_put_contents($path, $configuration);

    return $path;
}

/**
 * Makes each parallel worker's database a copy of one migrated template, rebuilt only when the migration fingerprint
 * differs. The answered connection holds the run's databases until it ends, and the databases of removed worktrees are
 * dropped first.
 *
 * @param  array<string, string>  $environment
 */
function prepareWorkerDatabases(string $root, array $environment, int $processes): PDO
{
    $named = (string) getenv('DB_DATABASE');
    $database = str_starts_with($named, 'journal_hooks_test') ? $named : 'journal_hooks_test';
    $template = "{$database}_template";
    $server = holdRunDatabases($root, $database);

    dropDatabasesOfRemovedWorktrees($server, $root, $database);

    $digest = run(['php', 'tests/bin/migration-fingerprint.php'], $environment, $root, true);

    $stored = $server->prepare(
        "select shobj_description(oid, 'pg_database') from pg_database where datname = ?",
    );

    $stored->execute([$template]);

    if ($stored->fetchColumn() !== $digest) {
        $server->exec(sprintf('drop database if exists "%s" with (force)', $template));
        $server->exec(sprintf('create database "%s"', $template));

        run(
            [
                'php',
                'artisan',
                'migrate:fresh',
                '--force',
            ],
            [
                ...$environment,
                'DB_DATABASE' => $template,
            ],
            $root,
            true,
        );

        $server->exec(sprintf('comment on database "%s" is %s', $template, $server->quote($digest)));
    }

    foreach (range(1, $processes) as $token) {
        $worker = "{$database}_test_{$token}";

        $server->exec(sprintf('drop database if exists "%s" with (force)', $worker));
        $server->exec(sprintf('create database "%s" template "%s"', $worker, $template));
        $server->exec(sprintf('comment on database "%s" is %s', $worker, $server->quote($digest)));
    }

    return $server;
}

/**
 * Holds the run's databases until its connection closes: a second run of the same checkout waits here until the first
 * ends, since both use the same databases. The holding connection probes its client every few seconds, so a run that
 * was stopped without closing it lets go of the lock within half a minute instead of holding it for good.
 */
function holdRunDatabases(string $root, string $database): PDO
{
    $server = testServer($root);

    $server->exec('set tcp_keepalives_idle = 10');
    $server->exec('set tcp_keepalives_interval = 5');
    $server->exec('set tcp_keepalives_count = 3');

    $server->prepare('select pg_advisory_lock(hashtext(?))')->execute([$database]);

    return $server;
}

/**
 * Drops the test databases of worktrees whose folder is gone, never the running one's, the main checkout's or the
 * shared ones; a worktree whose run holds its databases is left for a later run.
 */
function dropDatabasesOfRemovedWorktrees(PDO $server, string $root, string $running): void
{
    $marker = strpos($root, '/.journal/worktrees/');
    $project = $marker === false ? $root : substr($root, 0, $marker);

    $kept = array_map(
        fn (string $folder) => worktreeDatabaseOf(basename($folder)),
        glob("{$project}/.journal/worktrees/*/*", GLOB_ONLYDIR) ?: [],
    );

    $kept[] = worktreeDatabaseOf('main');
    $kept[] = $running;

    $pattern = '^journal_hooks_test_wt_[a-z0-9]+(_template|_test_[0-9]+)?$';
    $names = $server->prepare('select datname from pg_database where datname ~ ?');

    $names->execute([$pattern]);

    $removed = [];

    foreach ($names->fetchAll(PDO::FETCH_COLUMN) as $name) {
        $base = (string) preg_replace('/(_template|_test_[0-9]+)$/', '', (string) $name);

        if (! in_array($base, $kept, true)) {
            $removed[$base][] = (string) $name;
        }
    }

    foreach ($removed as $base => $databases) {
        $held = $server->prepare('select pg_try_advisory_lock(hashtext(?))');

        $held->execute([$base]);

        if ($held->fetchColumn() !== true) {
            continue;
        }

        foreach ($databases as $name) {
            $server->exec(sprintf('drop database if exists "%s" with (force)', $name));
        }

        $server->prepare('select pg_advisory_unlock(hashtext(?))')->execute([$base]);
    }
}

/**
 * How many workers a run of these paths starts: its --processes, else one for the first TESTS_PER_PROCESS tests it
 * runs and one more for each TESTS_PER_PROCESS after them, at most DEFAULT_PROCESSES, as each worker costs a start and
 * a database copy of its own.
 *
 * @param  list<string>  $options
 * @param  list<string>  $paths  the run's folders and test files; none runs every test
 */
function processesFor(string $root, array $options, array $paths): int
{
    foreach ($options as $option) {
        if (preg_match('/^--processes=(\\d+)$/', $option, $count) === 1) {
            return max(1, (int) $count[1]);
        }
    }

    if ($paths === []) {
        return DEFAULT_PROCESSES;
    }

    $tests = testCount($root, $paths, filterOf($options));

    return processesForTests($tests);
}

/**
 * How many workers a run of this many tests starts: one for the first TESTS_PER_PROCESS and one more for each
 * TESTS_PER_PROCESS after them, at most DEFAULT_PROCESSES.
 */
function processesForTests(int $tests): int
{
    return max(1, min(DEFAULT_PROCESSES, intdiv(max(0, $tests - 1), TESTS_PER_PROCESS) + 1));
}

/**
 * The run's --filter pattern, matched against each test's name as PHPUnit matches it; none runs every test.
 *
 * @param  list<string>  $options
 */
function filterOf(array $options): string|null
{
    foreach ($options as $option) {
        if (str_starts_with($option, '--filter=')) {
            return substr($option, strlen('--filter='));
        }
    }

    return null;
}

/**
 * The test methods the paths hold that the filter lets through.
 *
 * @param  list<string>  $paths
 */
function testCount(string $root, array $paths, string|null $filter = null): int
{
    $count = 0;

    foreach (testFilesOf($root, $paths) as $file) {
        preg_match_all('/function (test_\w+)\(/', (string) file_get_contents($file), $methods);

        $kept = array_filter($methods[1], fn (string $method) => $filter === null || preg_match("/{$filter}/", $method) === 1);
        $count += count($kept);
    }

    return $count;
}

/**
 * The test files the paths name or hold.
 *
 * @param  list<string>  $paths
 * @return list<string>
 */
function testFilesOf(string $root, array $paths): array
{
    $files = [];

    foreach ($paths as $path) {
        if (is_file("{$root}/{$path}")) {
            $files[] = "{$root}/{$path}";

            continue;
        }

        $folder = new RecursiveDirectoryIterator("{$root}/{$path}", FilesystemIterator::SKIP_DOTS);

        foreach (new RecursiveIteratorIterator($folder) as $file) {
            if (str_ends_with($file->getFilename(), 'Test.php')) {
                $files[] = $file->getPathname();
            }
        }
    }

    return $files;
}

/**
 * A connection to the test Postgres server itself, outside any test database.
 */
function testServer(string $root): PDO
{
    $settings = Dotenv\Dotenv::parse((string) file_get_contents("{$root}/.env"));

    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=postgres', $settings['DB_HOST'], $settings['DB_PORT']);

    return new PDO(
        $dsn,
        $settings['DB_USERNAME'],
        $settings['DB_PASSWORD'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ],
    );
}
