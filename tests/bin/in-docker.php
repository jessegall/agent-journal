<?php

declare(strict_types=1);

/*
 * Runs a composer script inside the project's queue container: on the host it hands the script and its arguments to
 * tools/container-run.sh, so a stopped run also ends inside the container; inside the container it runs the script
 * directly. The tests have no database outside Docker.
 */
if (! isset($argv[1])) {
    fwrite(STDERR, "Name the composer script to run.\n");

    exit(2);
}

require __DIR__.'/worktree-databases.php';

$script = $argv[1];
$arguments = array_slice($argv, 2);
$command = ['composer', 'run-script', $script, '--', ...$arguments];

$checkout = dirname(__DIR__, 2);
$worktreeAt = strpos($checkout, '/.journal/worktrees/');
$containerFolder = $worktreeAt === false ? '/app' : '/app'.substr($checkout, $worktreeAt);

// The container holds the main checkout and the worktrees under it alone: from any other copy a script would run over,
// and write in, the files of the journal that runs.
if (! file_exists('/.dockerenv') && $worktreeAt === false && is_file("{$checkout}/.git")) {
    fwrite(STDERR, "This copy does not stand in the container, so {$script} would run over the main checkout.\n");

    exit(2);
}

if (! file_exists('/.dockerenv') && in_array($script, ['test:affected-inside', 'test:changed-inside'], true)) {
    $arguments = affectedArgumentsFromHost($checkout, $arguments);

    $command = ['composer', 'run-script', $script, '--', ...$arguments];
}

if (! file_exists('/.dockerenv')) {
    $command = [
        'sh',
        dirname(__DIR__, 2).'/tools/container-run.sh',
        'queue',
        ...worktreeDatabase($checkout, $worktreeAt),
        '-w',
        $containerFolder,
        '--',
        ...$command,
    ];
}

$process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $checkout);

exit(is_resource($process) ? proc_close($process) : 1);

/**
 * A worktree's runs use its own databases, journal_hooks_test_wt_<folder>, kept from run to run so their migrated
 * template is reused; two runs of one worktree take turns on them (holdRunDatabases). The main checkout keeps the
 * default.
 *
 * @return list<string>
 */
function worktreeDatabase(string $checkout, int|false $worktreeAt): array
{
    if ($worktreeAt === false) {
        return [];
    }

    return ['-e', 'DB_DATABASE='.worktreeDatabaseOf(basename($checkout))];
}

/**
 * The container has no git, so the host names the changed files: the ones given, or those git finds since the
 * revision --since names, else those changed or added since HEAD; --none when nothing changed.
 *
 * @param  list<string>  $arguments
 * @return list<string>
 */
function affectedArgumentsFromHost(string $checkout, array $arguments): array
{
    $since = null;
    $named = [];
    $options = [];

    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--since=')) {
            $since = substr($argument, 8);
        } elseif (str_starts_with($argument, '--')) {
            $options[] = $argument;
        } else {
            $named[] = $argument;
        }
    }

    if ($named !== []) {
        return [...$options, ...$named];
    }

    $git = static function (string $command) use ($checkout): array {
        exec('git -C '.escapeshellarg($checkout).' '.$command, $lines);

        return $lines;
    };

    $files = $since === null
        ? [...$git('diff --name-only HEAD'), ...$git('ls-files --others --exclude-standard')]
        : $git('diff --name-only '.escapeshellarg($since));

    if ($files === []) {
        return ['--none'];
    }

    return [...$options, ...array_values(array_unique($files))];
}
