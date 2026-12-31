<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Tests\Support\ScanCache\ScanCache;

/**
 * Picks the tests a change can break from the code's syntax trees: the classes the changed files declare, then the
 * files that name them, outwards one ring at a time, also through interfaces, handlers, listeners, bindings, route
 * names and the tables a migration changes.
 */
final readonly class AffectedTestPicker
{
    /**
     * The most test methods an affected run takes; nearer rings are taken first.
     */
    public const int MOST_TEST_METHODS = 50;

    /**
     * The most steps out from the changed classes the reach goes.
     */
    private const int FARTHEST_REACH = 3;

    /**
     * The folders whose PHP files and scripts are read.
     */
    private const array CODE_FOLDERS = ['app', 'domain', 'database', 'resources/js', 'routes', 'tests'];

    /**
     * The folders of scripts that are generated from the PHP.
     */
    private const array GENERATED_FOLDERS = [
        'resources/js/actions/',
        'resources/js/generated/',
        'resources/js/routes/',
        'resources/js/wayfinder/',
    ];

    /**
     * The test files every affected run takes whole, since they judge the build and the code base itself.
     */
    private const array ALWAYS_RUN = [
        // A wrong list there costs every later check a full read of the code, and no changed class leads to it.
        'tests/Engine/AffectedTests/TypeChecksTest.php',
        // The writer of public copies is also scripts and a Dockerfile, which no changed class leads from.
        'tests/Install/ReleaseWritersTest.php',
    ];

    /**
     * The test folders an affected run leaves to their own jobs.
     */
    private const array SEPARATE_RUN_FOLDERS = [
        'tests/Architecture/',
        'tests/Everything/',
        'tests/Extension/',
        'tests/Fixtures/',
        'tests/Recordings/',
        'tests/Screens/',
    ];

    /**
     * The prefix of a changed file entry that names a Composer package whose locked version changed.
     */
    public const string PACKAGE = 'composer:';

    /**
     * The prefix of a changed file entry that names a config key whose value changed, such as config:journal.accounts.root.
     */
    public const string CONFIG = 'config:';

    /**
     * @param  string  $root  the project root the changed files are relative to
     */
    public function __construct(private string $root) {}

    /**
     * The test files and methods a change reaches, nearest first.
     *
     * @param  list<string>  $changedFiles  paths relative to the project root
     * @param  int  $mostMethods  the most test methods to take, less than the cap when other tests go first
     * @return AffectedTestSelection
     */
    public function for(array $changedFiles, int $mostMethods = self::MOST_TEST_METHODS): AffectedTestSelection
    {
        $index = CodeIndex::of($this->factsByFile(), FrontendModules::of($this->root));
        $changedFiles = $this->filesBehind($index, $changedFiles);
        $alwaysRun = array_filter($index->tests, $this->isAlwaysRun(?), ARRAY_FILTER_USE_KEY);
        $tests = array_diff_key($index->tests, $alwaysRun);
        $reached = array_values(array_filter($changedFiles, fn (string $file): bool => isset($index->facts[$file])));
        $ranked = $this->rankedAmong($reached, 0, [], $tests);
        $classes = $index->startingClassesOf($changedFiles, $reached, $this->root);
        $step = 0;
        $trail = [];
        $origin = [];

        foreach ($reached as $file) {
            $trail[$file] = new TrailStep($file, 0);

            foreach ($index->classesReachedThrough([$file]) as $name) {
                $origin[$name] ??= $file;
            }
        }

        while ($step < self::FARTHEST_REACH && $this->methodCountOf($ranked) < $mostMethods) {
            $step++;
            $users = array_values(array_diff($index->usersOf($classes), $reached));
            $namesByUser = $index->namesByUser($classes);

            $reached = [...$reached, ...$users];

            foreach ($users as $user) {
                $via = $namesByUser[$user];

                $from = array_values(
                    array_unique(
                        array_filter(array_map(fn (string $name): string|null => $origin[$name] ?? null, $via)),
                    ),
                );

                $trail[$user] = new TrailStep($user, $step, $via, $from);
            }

            foreach ($users as $user) {
                foreach ($index->classesReachedThrough([$user]) as $name) {
                    $origin[$name] ??= $user;
                }
            }

            $ranked = [...$ranked, ...$this->rankedAmong($users, $step, $classes, $tests)];

            $classes = $index->classesReachedThrough($users);
        }

        return AffectedTestSelection::nearestOf($ranked, $mostMethods, $step)
            ->withAlwaysRun($alwaysRun)
            ->withTrail($trail);
    }

    /**
     * Every PHP test file within the steps of the change, sorted; the ones every run takes among them.
     *
     * @param  list<string>  $changedFiles  paths relative to the project root
     * @param  int  $steps
     * @return list<string>
     */
    public function testFilesWithin(array $changedFiles, int $steps): array
    {
        $index = CodeIndex::of($this->factsByFile(), FrontendModules::of($this->root));
        $changedFiles = $this->filesBehind($index, $changedFiles);
        $reached = array_values(array_filter($changedFiles, fn (string $file): bool => isset($index->facts[$file])));
        $classes = $index->startingClassesOf($changedFiles, $reached, $this->root);

        for ($step = 0; $step < $steps; $step++) {
            $users = array_values(array_diff($index->usersOf($classes), $reached));
            $reached = [...$reached, ...$users];
            $classes = $index->classesReachedThrough($users);
        }

        $tests = [
            ...array_keys(array_intersect_key($index->tests, array_flip($reached))),
            ...array_keys(array_filter($index->tests, $this->isAlwaysRun(?), ARRAY_FILTER_USE_KEY)),
        ];

        $tests = array_values(array_unique(array_filter($tests, str_ends_with(?, '.php'))));

        sort($tests);

        return $tests;
    }

    /**
     * The changed files, with the code that uses a changed package or reads a changed config key in their place.
     *
     * @param  CodeIndex  $index
     * @param  list<string>  $changedFiles
     * @return list<string>
     */
    private function filesBehind(CodeIndex $index, array $changedFiles): array
    {
        $packages = self::namesAfter(self::PACKAGE, $changedFiles);

        $changedFiles = [
            ...array_diff($changedFiles, array_map(fn (string $package): string => self::PACKAGE.$package, $packages)),
            ...$this->filesUsingPackages($index, $packages),
        ];

        $configKeys = self::namesAfter(self::CONFIG, $changedFiles);

        return [
            ...array_diff($changedFiles, array_map(fn (string $key): string => self::CONFIG.$key, $configKeys)),
            ...$this->filesReadingConfig($index, $configKeys),
        ];
    }

    /**
     * The code files that read a changed config key, a key inside it or the key around it: a read of journal.accounts
     * reads a change of journal.accounts.root, and so does a read of journal.accounts.root.path.
     *
     * @param  CodeIndex  $index
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function filesReadingConfig(CodeIndex $index, array $keys): array
    {
        $names = array_filter(
            array_keys($index->users),
            fn (string $name): bool => str_starts_with($name, CodeIndex::CONFIG) && array_any(
                $keys,
                fn (string $key): bool => $this->isRelatedKey(substr($name, strlen(CodeIndex::CONFIG)), $key),
            ),
        );

        return $index->usersOf(array_values($names));
    }

    /**
     * Whether a key read is the changed key, a key inside it or the key around it.
     */
    private function isRelatedKey(string $read, string $changed): bool
    {
        return $read === $changed || str_starts_with($changed, $read.'.') || str_starts_with($read, $changed.'.');
    }

    /**
     * The code files that name a class of the packages, by the namespaces the lock file's autoload gives each package.
     *
     * @param  CodeIndex  $index
     * @param  list<string>  $packages
     * @return list<string>
     */
    private function filesUsingPackages(CodeIndex $index, array $packages): array
    {
        $lock = is_file($this->root.'/composer.lock') ? json_decode(
            (string) file_get_contents($this->root.'/composer.lock'),
            true,
        ) : [];

        $namespaces = [];

        foreach ([...$lock['packages'] ?? [], ...$lock['packages-dev'] ?? []] as $package) {
            if (in_array($package['name'] ?? '', $packages, true)) {
                $namespaces = [
                    ...$namespaces,
                    ...array_keys($package['autoload']['psr-4'] ?? []),
                    ...array_keys($package['autoload']['psr-0'] ?? []),
                ];
            }
        }

        $names = array_filter(
            array_keys($index->users),
            fn (string $name): bool => array_any(
                $namespaces,
                fn (int|string $namespace): bool => $namespace !== '' && str_starts_with($name, rtrim((string) $namespace, '\\').'\\'),
            ),
        );

        return $index->usersOf(array_values($names));
    }

    /**
     * Whether a test file belongs to a folder every affected run takes whole.
     */
    private function isAlwaysRun(string $path): bool
    {
        return array_any(self::ALWAYS_RUN, str_starts_with($path, ?));
    }

    /**
     * The test methods of each named test class the code holds, by class.
     *
     * @param  list<string>  $classes
     * @return array<string, list<string>>
     */
    public function testMethodsOf(array $classes): array
    {
        $found = [];

        foreach (CodeIndex::of($this->factsByFile(), FrontendModules::of($this->root))->tests as $facts) {
            $class = $facts->declares[0] ?? '';

            if (in_array($class, $classes, true)) {
                $found[$class] = $facts->testMethods;
            }
        }

        return $found;
    }

    /**
     * Each PHP file and script of the code folders, by its path relative to the root, with its facts; only a file whose facts are
     * not kept yet is parsed.
     *
     * @return array<string, FileSummary>
     */
    private function factsByFile(): array
    {
        $paths = [];

        foreach (self::CODE_FOLDERS as $folder) {
            $folderPath = "{$this->root}/{$folder}";

            if (! is_dir($folderPath)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($folderPath, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($files as $file) {
                $path = substr($file->getPathname(), strlen($this->root) + 1);

                $isRead = $file->getExtension() === 'php' || FrontendModules::isScript($path);

                if (! $isRead || array_any(
                    [...self::SEPARATE_RUN_FOLDERS, ...self::GENERATED_FOLDERS],
                    str_starts_with($path, ?),
                )) {
                    continue;
                }

                $paths[$path] = $file->getPathname();
            }
        }

        $found = ScanCache::findingsByFile(CodeScan::installed(), array_values($paths));

        return array_map(static fn (string $path): FileSummary => $found[$path][0], $paths);
    }

    /**
     * The test files among the files one step reached, the file naming more of the step's classes first, then by path.
     *
     * @param  list<string>  $paths
     * @param  int  $step
     * @param  list<string>  $classes  the classes whose users this step reached
     * @param  array<string, FileSummary>  $tests
     * @return list<RankedTest>
     */
    private function rankedAmong(array $paths, int $step, array $classes, array $tests): array
    {
        $ranked = [];
        $isInRing = array_fill_keys($classes, true);

        foreach ($paths as $path) {
            if (isset($tests[$path])) {
                $class = $tests[$path]->declares[0] ?? '';
                $connections = count(array_intersect_key(array_flip($tests[$path]->names), $isInRing));

                $ranked[] = new RankedTest(
                    file: $path,
                    class: $class,
                    methods: $tests[$path]->testMethods,
                    step: $step,
                    connections: $connections,
                );
            }
        }

        usort($ranked, fn (RankedTest $first, RankedTest $second): int => [$second->connections, $first->file]
            <=> [$first->connections, $second->file]);

        return $ranked;
    }

    /**
     * What follows the prefix in each file that starts with it.
     *
     * @param  string  $prefix
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function namesAfter(string $prefix, array $files): array
    {
        $prefixed = array_values(array_filter($files, str_starts_with(?, $prefix)));

        return array_map(static fn (string $file): string => substr($file, strlen($prefix)), $prefixed);
    }

    /**
     * The number of test methods the ranked tests hold.
     *
     * @param  list<RankedTest>  $ranked
     * @return int
     */
    private function methodCountOf(array $ranked): int
    {
        return array_sum(array_map(fn (RankedTest $test): int => count($test->methods), $ranked));
    }
}
