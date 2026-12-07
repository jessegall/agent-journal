<?php

declare(strict_types=1);

/**
 * Reads the names declared by PHP, frontend and shell files through ScanCache, along with project file names.
 */

use PhpParser\Node;
use Tests\Architecture\Support\ToolFileScan;
use Tests\Support\ScanCache\ScanCache;

require_once __DIR__.'/declared-names.php';
require_once __DIR__.'/shell-scripts.php';
require_once __DIR__.'/FrontendNameScan.php';
require_once __DIR__.'/PhpNameScan.php';

/**
 * Where the project's own code is.
 */
const PROJECT_FOLDERS = [
    'app',
    'domain',
    'resources/js',
    'tests',
    'tools',
    'scripts',
    '.docker',
    'database',
    'config',
    'routes',
];

/**
 * What holds no name of the project's own: installed, generated, built or recorded files, and the fixture that holds
 * every naming fault on purpose for the test that proves the scan finds them.
 */
const NOT_PROJECT_NAMES = '#(^|/)(vendor|node_modules|\.build|testdata)/|resources/js/(generated|actions|routes)/'
    .'|/Models/Concerns/Api/|tests/Fixtures/Architecture/Names/#';

/**
 * @param  list<string>  $paths
 * @param  list<string>  $frontendRoots
 * @return list<DeclaredName>
 */
function projectNames(array $paths, array $frontendRoots = []): array
{
    $root = dirname(__DIR__, 2);
    $files = projectFiles($paths);
    $php = [];
    $frontend = [];
    $shell = [];

    foreach ($files as $file) {
        $path = "{$root}/{$file}";

        match (pathinfo($file, PATHINFO_EXTENSION)) {
            'php' => $php[] = $path,
            'ts', 'vue' => $frontend[] = $path,
            default => $shell[] = $path,
        };
    }

    $context = ['root' => $root];
    $tool = basename(__FILE__);
    $phpScan = new PhpNameScan($root);
    $shellScan = ToolFileScan::text($tool, 'shellNamesIn', $context);
    $frontendScan = FrontendNameScan::forRoot($root);
    $roots = array_map(fn (string $path) => projectPath(realpath($path) ?: $path, $root), $frontendRoots ?: $paths);
    $frontendFiles = array_filter(
        $frontend,
        fn (string $path) => isFrontendNameSource(projectPath($path, $root), $roots),
    );

    $phpNames = [];

    foreach (array_chunk($php, 256) as $batch) {
        array_push($phpNames, ...ScanCache::findings($phpScan, $batch));
        ScanCache::forget();
    }
    $names = namesWithTraitOverrides($phpNames);
    unset($phpNames);

    array_push($names, ...ScanCache::findings($frontendScan, array_values($frontendFiles)));
    ScanCache::forget();
    array_push($names, ...ScanCache::findings($shellScan, $shell), ...fileNames($files));
    ScanCache::forget();

    return $names;
}

/**
 * @param  list<string>  $roots
 */
function isFrontendNameSource(string $file, array $roots): bool
{
    if (str_ends_with($file, '.test.ts') || str_ends_with($file, '.d.ts')) {
        return false;
    }

    return array_any($roots, function (string $root) use ($file): bool {
        if ($file === $root) {
            return true;
        }

        $prefix = $root === '.' ? '' : rtrim($root, '/').'/';

        if (! str_starts_with($file, $prefix)) {
            return false;
        }

        $folders = explode('/', dirname(substr($file, strlen($prefix))));

        $excluded = [
            'node_modules',
            'vendor',
            'generated',
            'actions',
            'routes',
            'wayfinder',
            'testdata',
        ];

        return array_intersect($folders, $excluded) === [];
    });
}

/**
 * The files git keeps or would keep under the paths, without what holds no name of the project's own unless a path
 * names it, as the naming test names its fixture.
 *
 * @param  list<string>  $paths
 * @return list<string>
 */
function projectFiles(array $paths): array
{
    $listed = commandLines([...projectGit(), 'ls-files', '-co', '--exclude-standard', '--', ...$paths]);
    $named = array_filter($paths, fn (string $path) => preg_match(NOT_PROJECT_NAMES, rtrim($path, '/').'/') === 1);

    return array_values(array_filter($listed, fn (string $file) => is_file($file)
        && (preg_match(NOT_PROJECT_NAMES, $file) !== 1
            || array_any($named, fn (string $path) => $file === $path || str_starts_with($file, rtrim($path, '/').'/')))));
}

/** @return list<string> */
function projectGit(): array
{
    $root = dirname(__DIR__, 2);
    $pointer = $root.'/.git';

    if (! is_file($pointer) || ! str_contains($root, '/.journal/worktrees/')) {
        return ['git'];
    }

    $metadata = trim(substr((string) file_get_contents($pointer), strlen('gitdir: ')));

    if (is_dir($metadata)) {
        return ['git'];
    }

    $gitFolder = dirname($root, 4).'/.git/worktrees/'.basename($metadata);

    if (! is_dir($gitFolder)) {
        return ['git'];
    }

    return [
        'git',
        '--git-dir='.$gitFolder,
        '--work-tree='.$root,
    ];
}

/**
 * The frontend's names, as list-frontend-names.ts reads them from the .ts and .vue files under the paths or named.
 *
 * @param  list<string>  $paths
 * @return list<DeclaredName>
 */
function frontendNames(array $paths): array
{
    $sources = array_values(array_filter($paths, fn (string $path) => is_dir($path) || preg_match('/\.(ts|vue)$/', $path) === 1));

    if ($sources === []) {
        return [];
    }

    $lines = commandLines(['node', '--experimental-strip-types', __DIR__.'/list-frontend-names.ts', ...$sources]);

    return array_map(function (string $line): DeclaredName {
        [$declarationType, $name, $location] = explode("\t", $line) + [
            1 => '',
            2 => '',
        ];

        return new DeclaredName($declarationType, $name, $location);
    }, $lines);
}

/**
 * One name a shell script declares, from its line "type<TAB>name<TAB>file"; a function names an action.
 */
function shellDeclaredName(string $line): DeclaredName
{
    [$declarationType, $name, $location] = explode("\t", $line) + [
        1 => '',
        2 => '',
    ];

    return new DeclaredName($declarationType, $name, $location, $declarationType === 'function' ? 'action' : 'thing');
}

/**
 * The names one file declares when it is a shell script, placed by its path in the project.
 *
 * @param  list<Node>  $tree
 * @param  array{root: string}  $context
 * @return list<DeclaredName>
 */
function shellNamesIn(string $path, string $code, array $tree, array $context): array
{
    $script = ShellScript::inCode(projectPath($path, $context['root']), $code);

    if ($script === null) {
        return [];
    }

    return shellNamesOf($script);
}

/**
 * @return list<DeclaredName>
 */
function shellNamesOf(ShellScript $script): array
{
    $lines = array_map(fn (string $name) => "{$name}\t{$script->path}", $script->names());

    return array_map(shellDeclaredName(...), $lines);
}

/**
 * A file's path from the project's root, as the names report it and the naming rules match their folders against.
 */
function projectPath(string $path, string $root): string
{
    $prefix = rtrim($root, '/').'/';

    if ($path === $root) {
        return '.';
    }

    if (str_starts_with($path, $prefix)) {
        return substr($path, strlen($prefix));
    }

    return $path;
}

/**
 * The file names, each without its extensions: a PHP or Vue file is left out, since it is named for the class or
 * component it holds, and a shell script is an action.
 *
 * @param  list<string>  $files
 * @return list<DeclaredName>
 */
function fileNames(array $files): array
{
    $named = array_filter($files, fn (string $file) => ! preg_match('/\.(php|vue)$/', $file));

    return array_values(array_map(function (string $file): DeclaredName {
        $name = str_replace(['-', '.'], '_', (string) preg_replace('/\..*$/', '', basename($file)));

        return new DeclaredName('file', $name, $file, str_ends_with($file, '.sh') ? 'action' : 'thing');
    }, $named));
}

/**
 * The lines a command prints, without empty ones; a command that fails stops the scan with what it printed.
 *
 * @param  list<string>  $command
 * @return list<string>
 */
function commandLines(array $command): array
{
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

    if ($process === false) {
        fwrite(STDERR, 'Could not start '.implode(' ', $command)."\n");

        exit(2);
    }

    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);

    if (proc_close($process) !== 0) {
        fwrite(STDERR, implode(' ', $command)." failed:\n{$errors}");

        exit(2);
    }

    return array_values(array_filter(explode("\n", (string) $output), fn (string $line) => $line !== ''));
}
