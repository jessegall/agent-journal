<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Architecture\Support\ChangedCode;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Architecture\TestCase;
use Tests\Support\AffectedTests\AffectedTestPicker;
use Tests\Support\AffectedTests\ChangedProofs;
use Tests\Support\AffectedTests\ChangedSuites;
use Tests\Support\AffectedTests\CodeReading;
use Tests\Support\AffectedTests\CodeScan;
use Tests\Support\AffectedTests\ConfigChange;
use Tests\Support\AffectedTests\FormattingChecks;
use Tests\Support\AffectedTests\ListedTests;
use Tests\Support\AffectedTests\MadeDatabase;
use Tests\Support\AffectedTests\PackageChange;
use Tests\Support\AffectedTests\TraitFiles;
use Tests\Support\AffectedTests\TypeChecks;

/*
 * Checks a change: runs at most 50 tests it can break, and judges the changed files alone by the code rules and their
 * types. It takes the changes git sees, those since --since=<commit>, or the paths given.
 *
 *   composer test:affected
 *   composer test:affected -- --since=main
 *   composer test:affected -- domain/Tasks/src/Commands/CreateTask/CreateTaskCommand.php
 *
 * With --suites it runs the whole suite of each changed domain, every changed test, and of all others the tests that
 * reach the change, over as many --processes as it names. --until=<commit> names the end, which has to be checked out.
 *
 *   composer test:changed -- --since=version-6 --processes=4
 */

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';
require __DIR__.'/test-runs.php';

// A busy machine makes any query slow, and reporting one needs the Redis of the application, which tests do not have.
putenv('JOURNAL_SLOW_QUERY_MILLISECONDS=0');

// The test runs get the shell's environment with APP_ENV testing, so phpunit.xml chooses their database, settings and
// queue. It is read before the application starts: starting it puts the .env values into the environment, and a run
// that got them would queue its jobs on the development stack's queue instead of running them.
$environment = [
    ...getenv(),
    'APP_ENV' => 'testing',
];

// The worker databases are reached through the application's own database settings.
$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

// The framework shows an uncaught error and still ends with 0, so a run that broke off would count as passed.
restore_exception_handler();

$arguments = array_slice($_SERVER['argv'] ?? [], 1);
$since = null;
$until = null;
$base = null;
$takesSuites = false;
$options = [];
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

    if (str_starts_with($argument, '--until=')) {
        $until = substr($argument, 8);

        continue;
    }

    if ($argument === '--suites') {
        $takesSuites = true;

        continue;
    }

    if (str_starts_with($argument, '--processes=')) {
        $options[] = $argument;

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
                git is not available here: name the changed files, for example
                composer test:affected -- $(git diff --name-only HEAD).

                TEXT,
            );

            exit(2);
        }

        return $lines;
    };

    $isAtEnd = $until === null
        || $git('rev-parse '.escapeshellarg("{$until}^{tree}")) === $git('rev-parse HEAD^{tree}');

    if (! $isAtEnd) {
        fwrite(STDERR, "Check out {$until} first: the tests run on the files that stand here.\n");

        exit(2);
    }

    // A worker's worktree judges everything it changed against its base branch, the branch the main checkout holds. A
    // moved file is named by its old path too, so the tests still naming the old class are found.
    $isWorktree = $git('rev-parse --git-dir') !== $git('rev-parse --git-common-dir');
    $base = $since ?? ($isWorktree ? ($git('merge-base HEAD '.escapeshellarg(baseBranchOf($git)))[0] ?? null) : null);

    $files = $base === null
        ? [...$git('diff --name-only --no-renames HEAD'), ...$git('ls-files --others --exclude-standard')]
        : [
            ...$git('diff --name-only --no-renames '.escapeshellarg($base)),
            ...$git('ls-files --others --exclude-standard'),
        ];
}

$files = array_values(array_unique(array_filter($files)));

if ($files === []) {
    fwrite(STDOUT, "Nothing changed, so no test runs.\n");

    exit(0);
}

$formatters = FormattingChecks::commandsFor($files, $root);
$formatExitCode = 0;

foreach ($formatters as $subject => $command) {
    fwrite(STDOUT, "\nChecking {$subject}:\n");

    if ($command[0] === 'rustfmt' && new ExecutableFinder()->find('rustfmt') === null) {
        fwrite(STDERR, "rustfmt is missing. Rebuild the development image before checking Rust files.\n");
        $formatExitCode = max($formatExitCode, 127);

        continue;
    }

    $formatExitCode = max($formatExitCode, (int) run($command, $environment, $root, false));
}

if ($formatExitCode !== 0) {
    exit($formatExitCode);
}

$formatterCount = count($formatters);
$environment[TestCase::CHANGED_FILES] = implode("\n", $files);

// The file keeps the changed lines out of every test process's argument list.
if (! isset($environment[ChangedCode::LINES]) || str_starts_with($environment[ChangedCode::LINES], '{')) {
    $changedLines = tempnam(sys_get_temp_dir(), 'changed-lines-');
    $json = $environment[ChangedCode::LINES]
        ?? json_encode(changedLinesOf($root, $base ?? 'HEAD', $files), JSON_FORCE_OBJECT);
    file_put_contents($changedLines, $json);
    $environment[ChangedCode::LINES] = $changedLines;
    register_shutdown_function(static fn () => @unlink($changedLines));
}
$traced = withChangedConfig(withChangedPackages($files, $root, $base ?? 'HEAD'), $root, $base ?? 'HEAD');

$reading = CodeReading::begin(CodeScan::installed());

if ($takesSuites) {
    $reached = new AffectedTestPicker($root)->testFilesWithin($traced, ChangedSuites::FARTHEST_REACH);
    $suites = ChangedSuites::of($files, $reached, suiteFoldersOf($root));

    fwrite(STDOUT, implode("\n", ['Testing what changed:', ...$suites->lines()])."\n");

    $processes = processesFor($options);
    $heldDatabases = prepareWorkerDatabases($root, $environment, $processes);
    $configuration = configurationFor($root, $suites->paths());
    $exitCode = (int) run(parallelCommand($processes, $configuration), $environment, $root, false);

    @unlink($configuration);

    $rulesExitCode = checkChangedFileRules($files, $environment, $root);

    endCheck($reading, max($exitCode, $rulesExitCode, checkTypes($files, $environment, $root)), $formatterCount);
}

// One PHPUnit runs so few tests: ParaTest, its worker and a database for that worker would take longer than they save.
// The database is kept between runs, and a test makes it anew when the migrations changed.
$environment['DB_DATABASE'] = testDatabase();
$heldDatabase = holdRunDatabases($root, $environment['DB_DATABASE']);

$selection = new AffectedTestPicker($root)->for($traced);

if ($selection->files() === []) {
    fwrite(STDOUT, "No test reaches the changed code.\n");

    $rulesExitCode = checkChangedFileRules($files, $environment, $root);

    endCheck($reading, max($rulesExitCode, checkTypes($files, $environment, $root)), $formatterCount);
}

$configuration = configurationFor($root, $selection->phpFiles());

// The proofs of changed rules and tools, which run with the code rules, are tests too.
$proofCount = ChangedProofs::of($files)->count();
$listed = ListedTests::nearestOf($selection, AffectedTestPicker::MOST_TEST_METHODS - $proofCount);

fwrite(STDOUT, sprintf(
    'Running the %d tests nearest the change, in %d files, reached %d rings out; %d reached tests left out.'."\n",
    $listed->count + $proofCount,
    count($selection->files()),
    $selection->farthestStep,
    $selection->leftOut + $listed->leftOut,
));

foreach ($selection->trailToTests() as $step) {
    $via = $step->via === [] ? '' : ' via '.implode(', ', $step->via);

    fwrite(STDOUT, "  ring {$step->step}: {$step->file}{$via}\n");
}

$exitCode = 0;

foreach ($listed->countsByFilter() as $filter => $count) {
    $arguments = ["--configuration={$configuration}", "--filter={$filter}"];
    $exitCode = max($exitCode, runTests($arguments, $count, $environment, $root));
}

@unlink($configuration);
$exitCode = max($exitCode, runFrontendTests($listed->frontendFiles, $environment, $root));
$rulesExitCode = checkChangedFileRules($files, $environment, $root);

endCheck($reading, max($exitCode, $rulesExitCode, checkTypes($files, $environment, $root)), $formatterCount);

/**
 * Says in one line what the check did and ends it; one that did too much fails with the numbers.
 */
function endCheck(CodeReading $reading, int $exitCode, int $formatters): never
{
    $work = $reading->end(startedPrograms());

    fwrite(STDOUT, "\n{$work->line()}\n");

    foreach ($work->faults($formatters) as $fault) {
        fwrite(STDERR, "The check does too much work: {$fault}. Find what causes it; never raise the limit for it.\n");

        $exitCode = max(1, $exitCode);
    }

    exit($exitCode);
}

/**
 * How the test database stands now; blank for one that is not there yet.
 */
function madeDatabase(string $root, string $name): MadeDatabase
{
    try {
        return MadeDatabase::on(testServer($root, $name));
    } catch (PDOException) {
        return new MadeDatabase('', 0);
    }
}

/**
 * The command that runs the tests of a configuration over the processes.
 *
 * @param  int  $processes
 * @param  string  $configuration
 * @return list<string>
 */
function parallelCommand(int $processes, string $configuration): array
{
    return [
        'php',
        'artisan',
        'test',
        '--parallel',
        "--processes={$processes}",
        ...PARALLEL_RUNNER_OPTIONS,
        "--configuration={$configuration}",
    ];
}

/**
 * The folders whose tests are a suite of their own: those of each domain, and those in tests.
 *
 * @param  string  $root
 * @return list<string>
 */
function suiteFoldersOf(string $root): array
{
    $folders = [];

    foreach (['domain/*/tests', 'domain/Core/*/tests', 'tests/*'] as $pattern) {
        foreach (glob("{$root}/{$pattern}", GLOB_ONLYDIR) ?: [] as $folder) {
            $folders[] = substr($folder, strlen($root) + 1);
        }
    }

    return array_values(array_diff($folders, ChangedSuites::WITHOUT_SUITE));
}

/**
 * Judges the changed files by the architecture rules that judge a file apart, and runs the proofs of the rules and
 * tools that changed themselves. It follows the tests, so one process runs at a time.
 *
 * @param  list<string>  $files
 * @param  array<string, string>  $environment
 * @param  string  $root
 * @return int
 */
function checkChangedFileRules(array $files, array $environment, string $root): int
{
    if (! array_any($files, static fn (string $file): bool => is_file("{$root}/{$file}"))) {
        fwrite(STDOUT, "\nEvery changed file is gone, so no code rule has anything to judge.\n");

        return 0;
    }

    fwrite(STDOUT, "\nChecking the code rules on the changed files:\n");

    $proofs = ChangedProofs::of($files);
    $arguments = [
        "--filter=/test_the_changed_files_keep_every_rule{$proofs->filterPart()}/",
        'tests/Architecture/ArchitectureTest.php',
    ];

    $database = testDatabase();
    $before = madeDatabase($root, $database);
    $exitCode = runTests($arguments, $proofs->count() + 1, $environment, $root);

    if (madeDatabase($root, $database)->isMadeAgainSince($before)) {
        fwrite(STDERR, "The code rules made the test database anew, although its migrations are the same.\n");

        return max(1, $exitCode);
    }

    return $exitCode;
}

/**
 * Checks the types of the changed files (TypeChecks), one after the other.
 *
 * @param  list<string>  $files
 * @param  array<string, string>  $environment
 * @param  string  $root
 * @return int
 */
function checkTypes(array $files, array $environment, string $root): int
{
    $exitCode = 0;

    $present = array_values(array_filter($files, static fn (string $file): bool => is_file("{$root}/{$file}")));

    $checked = [...$present, ...TraitFiles::usedBy($present, $root)];

    foreach (TypeChecks::commandsFor($checked) as $subject => $command) {
        fwrite(STDOUT, "\nChecking {$subject}:\n");

        $exitCode = max($exitCode, (int) run($command, $environment, $root, false));
    }

    return $exitCode;
}

/**
 * The first and last line of each part of the files that differs from the base; a file git does not know yet or that
 * does not differ is left out, so all of it is judged.
 *
 * @param  list<string>  $files
 * @return array<string, list<array{int, int}>>
 */
function changedLinesOf(string $root, string $base, array $files): array
{
    $gitCommand = implode(' ', array_map(escapeshellarg(...), ProjectNameReader::projectGit()));
    $arguments = escapeshellarg($root).' diff -U0 '.escapeshellarg($base).' --';
    $lines = [];
    $ranges = [];
    $file = null;

    // A command line holds only so many paths, and exec adds to the lines it already has.
    foreach (array_chunk(array_map(escapeshellarg(...), $files), 500) as $paths) {
        exec("{$gitCommand} -C {$arguments} ".implode(' ', $paths).' 2>/dev/null', $lines);
    }

    foreach ($lines as $line) {
        if (str_starts_with($line, '+++ ')) {
            $file = str_starts_with($line, '+++ b/') ? substr($line, 6) : null;
        } elseif ($file !== null && preg_match('/^@@ .* \+(\d+)(?:,(\d+))? @@/', $line, $part) === 1) {
            $first = (int) $part[1];
            $ranges[$file][] = [$first, $first + max(1, (int) ($part[2] ?? 1)) - 1];
        }
    }

    return $ranges;
}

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

/**
 * The changed files with composer.lock and composer.json replaced by an entry for each package whose locked version or
 * required constraint changed, which the picker follows to the code using that package's namespaces.
 *
 * @param  list<string>  $files
 * @return list<string>
 */
function withChangedPackages(array $files, string $root, string $base): array
{
    $packages = [];

    if (in_array('composer.lock', $files, true)) {
        $was = lockedVersionsOf(committedTextOf($root, $base, 'composer.lock'));
        $now = lockedVersionsOf((string) @file_get_contents($root.'/composer.lock'));
        $packages = PackageChange::namesBetween($was, $now);
    }

    if (in_array('composer.json', $files, true)) {
        $was = requiredConstraintsOf(committedTextOf($root, $base, 'composer.json'));
        $now = requiredConstraintsOf((string) @file_get_contents($root.'/composer.json'));

        $packages = [...$packages, ...PackageChange::namesBetween($was, $now)];
    }

    return [
        ...array_values(array_diff($files, ['composer.lock', 'composer.json'])),
        ...array_map(
            fn (string $package): string => AffectedTestPicker::PACKAGE.$package,
            array_values(array_unique($packages)),
        ),
    ];
}

/**
 * The changed files with each changed config file replaced by an entry for each key whose value changed, which the
 * picker follows to the code that reads that key; a file that cannot be read stands for all of its keys.
 *
 * @param  list<string>  $files
 * @return list<string>
 */
function withChangedConfig(array $files, string $root, string $base): array
{
    $configFiles = array_filter($files, fn (string $file): bool => preg_match('~^config/[^/]+\.php$~', $file) === 1);
    $keys = [];

    foreach ($configFiles as $file) {
        $name = basename($file, '.php');
        $before = configValuesOf(committedTextOf($root, $base, $file));
        $after = configValuesOf((string) @file_get_contents("{$root}/{$file}"));
        $changed = ConfigChange::keysBetween($name, $before ?? [], $after ?? []);

        $keys = [...$keys, ...($before === null || $after === null ? [$name] : $changed)];
    }

    return [
        ...array_values(array_diff($files, $configFiles)),
        ...array_map(fn (string $key): string => AffectedTestPicker::CONFIG.$key, array_values(array_unique($keys))),
    ];
}

/**
 * The values a config file's text gives, read with the application's environment; none when it does not read.
 *
 * @return array<mixed>|null
 */
function configValuesOf(string $text): array|null
{
    if ($text === '') {
        return [];
    }

    $path = tempnam(sys_get_temp_dir(), 'affected-config-').'.php';

    file_put_contents($path, $text);

    try {
        $values = require $path;
    } catch (Throwable) {
        $values = null;
    } finally {
        @unlink($path);
    }

    if (is_array($values)) {
        return $values;
    }

    return null;
}

/**
 * A file as the base commit holds it; empty for a file it does not hold.
 */
function committedTextOf(string $root, string $base, string $path): string
{
    $gitCommand = implode(' ', array_map(escapeshellarg(...), ProjectNameReader::projectGit()));

    exec($gitCommand.' -C '.escapeshellarg($root).' show '.escapeshellarg("{$base}:{$path}").' 2>/dev/null', $lines);

    return implode("\n", $lines);
}

/**
 * The version constraint of each package composer.json requires, by name.
 *
 * @return array<string, string>
 */
function requiredConstraintsOf(string $json): array
{
    $decoded = json_decode($json, true);

    return [...(array) ($decoded['require'] ?? []), ...(array) ($decoded['require-dev'] ?? [])];
}

/**
 * Each package of a composer.lock text with its locked version, by name.
 *
 * @return array<string, string>
 */
function lockedVersionsOf(string $lock): array
{
    $decoded = json_decode($lock, true);
    $versions = [];

    foreach ([...$decoded['packages'] ?? [], ...$decoded['packages-dev'] ?? []] as $package) {
        $versions[(string) ($package['name'] ?? '')] = (string) ($package['version'] ?? '');
    }

    return $versions;
}
