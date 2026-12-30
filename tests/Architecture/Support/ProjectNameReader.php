<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Validators\Wording\FrontendNamesValidator;
use Tests\Architecture\Validators\Wording\PhpNamesValidator;
use Tests\Support\ScanCache\DeprecatedFile;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

/**
 * The names declared by the project's PHP, frontend and shell files, read through ScanCache, along with its file
 * names.
 */
final class ProjectNameReader
{
    /**
     * The folder of code that waits for its replacement, which no rule reads.
     */
    private const string DEPRECATED_FOLDER = 'Deprecated/';

    /**
     * Where the project's own code is.
     */
    public const array PROJECT_FOLDERS = [
        'app',
        'domain',
        'resources',
        'installer',
        'install.sh',
        'update.sh',
        'tests',
        'tools',
        'scripts',
        '.docker',
        'database',
        'config',
        'routes',
        'packages',
    ];

    /**
     * What holds no name of the project's own: installed, generated, built or recorded files, and the fixtures, which
     * hold faults on purpose. A run that names a fixture folder reads it.
     */
    public const string NOT_PROJECT_NAMES = '#(^|/)(vendor|node_modules|\.build|testdata)/'
        .'|resources/js/(generated|actions|routes)/|/Models/Concerns/Api/|tests/Fixtures/#';

    /**
     * @param  list<string>  $paths
     * @param  list<string>  $frontendRoots
     * @param  string  $packageRoot
     * @param  bool  $keepsCode
     * @return list<DeclaredName>
     */
    public static function projectNames(
        array $paths,
        array $frontendRoots = [],
        string $packageRoot = '',
        bool $keepsCode = false,
    ): array {
        $root = $packageRoot === '' ? dirname(__DIR__, 3) : $packageRoot;

        $files = $packageRoot === '' ? self::projectFiles($paths) : array_map(
            fn (string $path): string => self::projectPath($path, $root),
            DomainFileReader::extensionFiles($root),
        );

        $skipsOldCode = ! array_any($paths, str_contains(?, self::DEPRECATED_FOLDER));
        $php = [];
        $frontend = [];
        $shell = [];

        foreach ($files as $file) {
            $path = "{$root}/{$file}";

            if ($skipsOldCode && self::isOldCode($file, $path)) {
                continue;
            }

            match (pathinfo($file, PATHINFO_EXTENSION)) {
                'php' => $php[] = $path,
                'ts', 'vue' => $frontend[] = $path,
                default => $shell[] = $path,
            };
        }

        $phpScan = new PhpNamesValidator();
        $shellScan = new ShellNamesScan($root);
        $frontendScan = new FrontendNamesValidator();

        $roots = array_map(
            fn (string $path) => self::projectPath(realpath($path) ?: $path, $root),
            $frontendRoots ?: $paths,
        );

        $frontendFiles = array_filter(
            $frontend,
            fn (string $path) => self::isFrontendNameSource(self::projectPath($path, $root), $roots),
        );

        $phpNames = [];

        foreach (array_chunk($php, 256) as $batch) {
            array_push($phpNames, ...ScanCache::findings($phpScan, $batch));

            if (! $keepsCode) {
                ScanCache::forget();
            }

        }

        $names = DeclaredNameReader::withTraitOverrides($phpNames);

        unset($phpNames);

        array_push($names, ...ScanCache::findings($frontendScan, array_values($frontendFiles)));

        if (! $keepsCode) {
            ScanCache::forget();
        }

        array_push($names, ...ScanCache::findings($shellScan, $shell), ...self::fileNames($files));

        if (! $keepsCode) {
            ScanCache::forget();
        }

        return $names;
    }

    /**
     * @param  string  $file
     * @param  list<string>  $roots
     * @return bool
     */
    private static function isFrontendNameSource(string $file, array $roots): bool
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

            $excluded = ['node_modules', 'vendor', 'generated', 'actions', 'routes', 'wayfinder', 'testdata'];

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
    public static function projectFiles(array $paths): array
    {
        $listed = self::commandLines([...self::projectGit(), 'ls-files', '-co', '--exclude-standard', '--', ...$paths]);
        $named = array_filter($paths, fn (string $path) => preg_match(self::NOT_PROJECT_NAMES, rtrim($path, '/').'/') === 1);

        return array_values(array_filter($listed, fn (string $file) => is_file($file)
            && (preg_match(self::NOT_PROJECT_NAMES, $file) !== 1
                || array_any($named, fn (string $path) => $file === $path || str_starts_with($file, rtrim($path, '/').'/')))));
    }

    /**
     * @return list<string>
     */
    public static function projectGit(): array
    {
        $root = dirname(__DIR__, 3);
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

        return ['git', '--git-dir='.$gitFolder, '--work-tree='.$root];
    }

    /**
     * A file's path from the project's root, as the names report it and the naming rules match their folders against.
     */
    public static function projectPath(string $path, string $root): string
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
    private static function fileNames(array $files): array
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
    public static function commandLines(array $command): array
    {
        $process = proc_open($command, [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);

        if ($process === false) {
            throw ProjectCommandFailed::notStarted($command);
        }

        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);

        if (proc_close($process) !== 0) {
            throw ProjectCommandFailed::failed($command, $errors);
        }

        return array_values(array_filter(explode("\n", (string) $output), fn (string $line) => $line !== ''));
    }

    /**
     * Whether the file's names no longer matter: it lies in a folder of code marked `@deprecated` or carries the tag
     * itself. A run that names such a folder reads it.
     */
    private static function isOldCode(string $file, string $path): bool
    {
        return str_contains($file, self::DEPRECATED_FOLDER) || DeprecatedFile::is($path);
    }
}
