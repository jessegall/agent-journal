<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Architecture\TestCase;
use Tests\Support\AffectedTests\AffectedTestPicker;

/*
 * Runs the tests a change can break, found ring by ring through the code's syntax trees (AffectedTestPicker), up to the
 * most test methods an affected run takes, or the whole suite when a file every test depends on changed. It reads the
 * changes git sees, or those since --since=<commit>, or the paths given.
 *
 *   composer test:affected
 *   composer test:affected -- --since=main
 *   composer test:affected -- domain/Rules/src/Commands/ApproveRule/ApproveRuleCommand.php
 */

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';
require __DIR__.'/test-runs.php';

// The test runs get the shell's environment with APP_ENV testing, so phpunit.xml chooses their database, settings and
// queue. It is read before the application starts: starting it puts the .env values into the environment, and a run
// that got them would queue its jobs on the development stack's queue instead of running them (task 6080).
$environment = [
    ...getenv(),
    'APP_ENV' => 'testing',
];

// The worker databases are reached through the application's own database settings.
$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$arguments = array_slice($_SERVER['argv'] ?? [], 1);
$since = null;
$files = [];

foreach ($arguments as $argument) {
    if ($argument === '--none') {
        fwrite(STDOUT, "No file changed, so no test is affected.\n");

        exit(0);
    }

    if (str_starts_with($argument, '--since=')) {
        $since = substr($argument, 8);

        continue;
    }

    $files[] = $argument;
}

if ($files === []) {
    $gitCommand = implode(' ', array_map(escapeshellarg(...), ProjectNameReader::projectGit()));

    $git = static function (string $command) use ($root, $gitCommand): array {
        exec($gitCommand.' -C '.escapeshellarg($root).' '.$command.' 2>/dev/null', $lines, $status);

        if ($status !== 0) {
            fwrite(
                STDERR,
                <<<'TEXT'
                git is not available here: name the changed files, for example composer test:affected -- $(git diff --name-only HEAD).

                TEXT,
            );

            exit(2);
        }

        return $lines;
    };

    // A worker's worktree judges everything it changed against its base branch, the branch the main checkout holds.
    $isWorktree = $git('rev-parse --git-dir') !== $git('rev-parse --git-common-dir');
    $base = $since ?? ($isWorktree ? ($git('merge-base HEAD '.escapeshellarg(baseBranchOf($git)))[0] ?? null) : null);

    $files = $base === null
        ? [
            ...$git('diff --name-only HEAD'),
            ...$git('ls-files --others --exclude-standard'),
        ]
        : [
            ...$git('diff --name-only '.escapeshellarg($base)),
            ...$git('ls-files --others --exclude-standard'),
        ];
}

$files = array_values(array_unique(array_filter($files)));

if ($files === []) {
    fwrite(STDOUT, "Nothing changed, so no test runs.\n");

    exit(0);
}

$selection = new AffectedTestPicker($root)->for($files);
$environment[TestCase::CHANGED_FILES] = implode("\n", $files);

if ($selection->isFull) {
    fwrite(STDOUT, 'A file every test depends on changed ('.implode(', ', $selection->globalFiles).'), so the whole suite runs.'."\n");

    exit((int) run(['php', 'artisan', 'test', '--parallel', ...PARALLEL_RUNNER_OPTIONS], $environment, $root, false));
}

if ($selection->files() === []) {
    fwrite(STDOUT, "No test reaches the changed code.\n");

    exit(0);
}

fwrite(STDOUT, sprintf(
    'Running the %d test methods nearest the change, in %d files, reached %d rings out; %d reached methods left out.'."\n",
    $selection->methodCount(),
    count($selection->files()),
    $selection->farthestStep,
    $selection->leftOut,
));

foreach ($selection->trailToTests() as $step) {
    $via = $step->via === [] ? '' : ' via '.implode(', ', $step->via);
    fwrite(STDOUT, "  ring {$step->step}: {$step->file}{$via}\n");
}

$configuration = configurationFor($root, $selection->files());
$processes = processesFor($root, [], $selection->files());
$heldDatabases = prepareWorkerDatabases($root, $environment, $processes);
$exitCode = (int) run(
    [
        'php',
        'artisan',
        'test',
        '--parallel',
        "--processes={$processes}",
        ...PARALLEL_RUNNER_OPTIONS,
        "--configuration={$configuration}",
        "--filter={$selection->filter()}",
    ],
    $environment,
    $root,
    false,
);
@unlink($configuration);
exit($exitCode);

/**
 * The branch the main checkout holds, which a worker's worktree was cut from.
 *
 * @param  Closure(string): list<string>  $git
 */
function baseBranchOf(Closure $git): string
{
    $common = $git('rev-parse --path-format=absolute --git-common-dir')[0] ?? '';

    exec('git -C '.escapeshellarg(dirname($common)).' rev-parse --abbrev-ref HEAD 2>/dev/null', $branch);

    return $branch[0] ?? 'HEAD';
}
