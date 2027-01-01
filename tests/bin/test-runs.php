<?php

declare(strict_types=1);

use Tests\Support\AffectedTests\RanTests;

require_once __DIR__.'/worktree-databases.php';

// The workers a run starts when its --processes names none: agents share the machine with the tests.
const DEFAULT_PROCESSES = 1;

// The runner that fails a crashed worker's tests and goes on; a worker restarts after this many tests, so a crash loses
// the results of at most so many.
const PARALLEL_RUNNER_OPTIONS = ['--runner=Tests\Support\Parallel\CrashTolerantParallelRunner', '--max-batch-size=100'];

/**
 * How many programs run() started, after this many more.
 */
function startedPrograms(int $more = 0): int
{
    static $count = 0;

    return $count += $more;
}

/**
 * Runs a command in the given environment: its output answered when kept, otherwise shown as it comes and its exit
 * code answered. A command whose output is kept and that fails is an error that holds that output.
 *
 * @param  list<string>  $command
 * @param  array<string, string>  $environment
 */
function run(array $command, array $environment, string $root, bool $shouldKeepOutput): string
{
    $streams = $shouldKeepOutput ? [
        1 => ['pipe', 'w'],
        2 => STDERR,
    ] : [
        1 => STDOUT,
        2 => STDERR,
    ];

    startedPrograms(1);

    $process = proc_open($command, $streams, $pipes, $root, $environment);

    if (! is_resource($process)) {
        fwrite(STDERR, 'Could not start: '.implode(' ', $command)."\n");

        exit(2);
    }

    $output = $shouldKeepOutput ? (string) stream_get_contents($pipes[1]) : '';
    $exitCode = proc_close($process);

    if ($shouldKeepOutput && $exitCode !== 0) {
        $line = implode(' ', $command);

        throw new RuntimeException("{$line} failed with exit code {$exitCode}:\n{$output}");
    }

    if ($shouldKeepOutput) {
        return $output;
    }

    return (string) $exitCode;
}

/**
 * Runs PHPUnit and gives its exit code; one that ended before all its tests ran fails, whatever it ended with.
 *
 * @param  list<string>  $arguments
 * @param  int  $expected  how many tests it has to run
 * @param  array<string, string>  $environment
 */
function runTests(array $arguments, int $expected, array $environment, string $root): int
{
    $report = "{$root}/".RanTests::REPORT;

    @unlink($report);

    $exitCode = (int) run(['php', 'vendor/bin/phpunit', ...$arguments], $environment, $root, false);
    $ran = RanTests::countIn($report);

    if ($ran >= $expected) {
        return $exitCode;
    }

    fwrite(STDERR, "\nThe tests ended early: {$ran} of {$expected} are reported, with exit code {$exitCode}. "
        ."Code 9 or 137 is a kill, mostly for want of memory.\n");

    return max(1, $exitCode);
}

/**
 * Runs files of tests of the frontend and gives the exit code. A machine that cannot run them fails and says so.
 *
 * @param  list<string>  $files
 * @param  array<string, string>  $environment
 */
function runFrontendTests(array $files, array $environment, string $root): int
{
    if ($files === []) {
        return 0;
    }

    $report = tempnam(sys_get_temp_dir(), 'affected-frontend-');
    $reporters = ['--reporter=default', '--reporter=junit', "--outputFile.junit={$report}"];

    fwrite(STDOUT, "\nRunning the frontend tests:\n");

    $exitCode = (int) run(['node', 'node_modules/vitest/vitest.mjs', 'run', ...$reporters, ...$files], $environment, $root, false);
    $ran = RanTests::countFilesIn($report);

    @unlink($report);

    if ($ran >= count($files)) {
        return $exitCode;
    }

    fwrite(STDERR, sprintf(
        "\nThe frontend tests did not run whole: %d of %d files are reported, with exit code %d. Does this machine lack "
            ."vitest or its Linux part? Then run the check on one that has it, such as with FAR=there.\n",
        $ran,
        count($files),
        $exitCode,
    ));

    return max(1, $exitCode);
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
 * The database a run of tests works in: the one the environment names when it is one for tests, so a run never touches
 * the database of the journal itself.
 */
function testDatabase(): string
{
    $named = (string) getenv('DB_DATABASE');
    $isTestDatabase = str_starts_with($named, 'journal_hooks_test')
        || str_ends_with($named, '_test')
        || str_ends_with($named, '_test_single');

    return $isTestDatabase ? $named : 'journal_hooks_test';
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
    // As phpunit.xml gives it to the tests: the tables of the shell stand in the test database itself.
    $environment['SHELL_DB_CONNECTION'] ??= 'pgsql';

    $database = testDatabase();
    $template = "{$database}_template";
    $server = holdRunDatabases($root, $database);

    dropDatabasesOfRemovedWorktrees($server, $root, $database);

    $digest = run(['php', 'tests/bin/migration-fingerprint.php'], $environment, $root, true);

    if (preg_match('/\A[0-9a-f]{64}\z/', $digest) !== 1) {
        throw new RuntimeException("Could not read the migration fingerprint of the test database, but:\n{$digest}");
    }

    $stored = $server->prepare(
        "select shobj_description(oid, 'pg_database') from pg_database where datname = ?",
    );

    $stored->execute([$template]);

    if ($stored->fetchColumn() !== $digest) {
        $server->exec(sprintf('drop database if exists "%s" with (force)', $template));
        $server->exec(sprintf('create database "%s"', $template));

        $result = run(
            ['php', 'artisan', 'migrate:fresh', '--force'],
            [
                ...$environment,
                'DB_DATABASE' => $template,
            ],
            $root,
            false,
        );

        if ($result !== '0') {
            throw new RuntimeException("The test database template migration failed with exit code {$result}.");
        }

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

        if (! $held->fetchColumn()) {
            continue;
        }

        foreach ($databases as $name) {
            $server->exec(sprintf('drop database if exists "%s" with (force)', $name));
        }

        $server->prepare('select pg_advisory_unlock(hashtext(?))')->execute([$base]);
    }
}

/**
 * How many workers a run starts: its --processes, else DEFAULT_PROCESSES.
 *
 * @param  list<string>  $options
 */
function processesFor(array $options): int
{
    foreach ($options as $option) {
        if (preg_match('/^--processes=(\\d+)$/', $option, $count) === 1) {
            return max(1, (int) $count[1]);
        }
    }

    return DEFAULT_PROCESSES;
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
 * A connection to the test Postgres server itself, outside any test database unless one is named. The settings of the container go before those
 * of the project, as a container made for tests has a server of its own.
 */
function testServer(string $root, string $database = 'postgres'): PDO
{
    $settings = [
        ...Dotenv\Dotenv::parse((string) file_get_contents("{$root}/.env")),
        ...array_filter(getenv(), static fn (string $name): bool => str_starts_with($name, 'DB_'), ARRAY_FILTER_USE_KEY),
    ];

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        $settings['DB_HOST'],
        $settings['DB_PORT'],
        $database,
    );

    return new PDO(
        $dsn,
        $settings['DB_USERNAME'],
        $settings['DB_PASSWORD'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
}
