<?php

declare(strict_types=1);

/**
 * Every name the project declares, read fresh from the code each time so nothing is written down: the PHP code's, the
 * frontend's, the shell scripts' and the file names.
 */

require_once __DIR__.'/declared-names.php';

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
    .'|tests/Fixtures/Architecture/Names/#';

/**
 * @param  list<string>  $paths
 * @return list<DeclaredName>
 */
function projectNames(array $paths): array
{
    $files = projectFiles($paths);
    $listed = array_filter([...frontendNames($paths), ...shellNames($paths)], fn (DeclaredName $declared) => in_array(
        (string) preg_replace('/:\d+$/', '', $declared->location),
        $files,
        true,
    ));

    return [
        ...declaredNames(array_values(array_filter($files, fn (string $file) => str_ends_with($file, '.php')))),
        ...$listed,
        ...fileNames($files),
    ];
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
    $listed = commandLines(['git', 'ls-files', '-co', '--exclude-standard', '--', ...$paths]);
    $named = array_filter($paths, fn (string $path) => preg_match(NOT_PROJECT_NAMES, rtrim($path, '/').'/') === 1);

    return array_values(array_filter($listed, fn (string $file) => is_file($file)
        && (preg_match(NOT_PROJECT_NAMES, $file) !== 1
            || array_any($named, fn (string $path) => $file === $path || str_starts_with($file, rtrim($path, '/').'/')))));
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
 * The shell scripts' function and variable names; every function is a step, so an action.
 *
 * @param  list<string>  $paths
 * @return list<DeclaredName>
 */
function shellNames(array $paths): array
{
    $lines = commandLines([PHP_BINARY, __DIR__.'/shell-scripts.php', 'names', ...$paths]);

    return array_map(function (string $line): DeclaredName {
        [$declarationType, $name, $location] = explode("\t", $line) + [
            1 => '',
            2 => '',
        ];

        return new DeclaredName($declarationType, $name, $location, $declarationType === 'function' ? 'action' : 'thing');
    }, $lines);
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
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);

    if (proc_close($process) !== 0) {
        fwrite(STDERR, implode(' ', $command)." failed:\n{$errors}");

        exit(2);
    }

    return array_values(array_filter(explode("\n", (string) $output), fn (string $line) => $line !== ''));
}
