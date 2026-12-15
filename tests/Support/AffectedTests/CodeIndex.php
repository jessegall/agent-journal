<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The code base as the affected-test selection walks it: what each file declares and which files name it.
 *
 * Route names and tables are walked like classes: a route file declares `route:<name>` and the files asking for that
 * route name it; a migration declares `table:<name>` and the model that maps the table names it.
 */
final readonly class CodeIndex
{
    /**
     * The prefix of a route name walked like a class.
     */
    public const string ROUTE = 'route:';

    /**
     * The prefix of a table name walked like a class.
     */
    public const string TABLE = 'table:';

    /**
     * The prefix of a config key walked like a class: a file that reads the key names it.
     */
    public const string CONFIG = 'config:';

    /**
     * The test groups an affected run leaves out.
     */
    private const array LEFT_OUT_GROUPS = ['end-to-end'];

    /**
     * @param  array<string, FileSummary>  $facts  each file by its path relative to the root
     * @param  array<string, list<string>>  $users  the files naming each class, route or table
     * @param  array<string, list<string>>  $links  the classes one call names with each class
     * @param  array<string, FileSummary>  $tests  the test files that hold test methods
     * @param  array<string, true>  $declared  the classes, routes and tables a file of the code declares
     */
    private function __construct(
        public array $facts,
        public array $users,
        public array $links,
        public array $tests,
        public array $declared,
    ) {}

    /**
     * The index of the files' facts.
     *
     * @param  array<string, FileSummary>  $facts
     * @return self
     */
    public static function of(array $facts): self
    {
        $users = [];
        $links = [];
        $tests = [];
        $declared = [];

        foreach ($facts as $path => $fact) {
            foreach (self::namedBy($fact) as $name) {
                $users[$name][] = $path;
            }

            foreach (self::declaredBy($fact) as $name) {
                $declared[$name] = true;
            }

            foreach ($fact->links as $linked) {
                foreach ($linked as $class) {
                    $links[$class] = [
                        ...$links[$class] ?? [],
                        ...array_diff($linked, [$class]),
                    ];
                }
            }

            if (str_ends_with($path, 'Test.php') && $fact->testMethods !== []) {
                $tests[$path] = $fact;
            }
        }

        $tests = array_filter($tests, fn (FileSummary $test): bool => ! self::isInLeftOutGroup($test, $facts));

        return new self(
            $facts,
            array_map(fn (array $paths): array => array_values(array_unique($paths)), $users),
            array_map(fn (array $linked): array => array_values(array_unique($linked)), $links),
            $tests,
            $declared,
        );
    }

    /**
     * Whether a test or a class it inherits from carries a group the affected run leaves out: end-to-end runs only when
     * asked for.
     *
     * @param  FileSummary  $test
     * @param  array<string, FileSummary>  $facts
     * @return bool
     */
    private static function isInLeftOutGroup(FileSummary $test, array $facts): bool
    {
        $byClass = [];

        foreach ($facts as $fact) {
            foreach ($fact->declares as $class) {
                $byClass[$class] = $fact;
            }
        }

        for ($depth = 0, $current = $test; $current !== null && $depth < 10; $depth++) {
            if (array_intersect($current->groups, self::LEFT_OUT_GROUPS) !== []) {
                return true;
            }

            $current = $byClass[$current->extends] ?? null;
        }

        return false;
    }

    /**
     * The files naming any of the classes, routes or tables.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function usersOf(array $names): array
    {
        return array_values(array_unique(array_merge([], ...array_map(fn (string $name): array => $this->users[$name] ?? [], $names))));
    }

    /**
     * The classes, routes and tables a change of the files reaches: what they declare and serve, and what a call names
     * with what they declare.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function classesReachedThrough(array $paths): array
    {
        $reached = [];

        foreach ($paths as $path) {
            $fact = $this->facts[$path] ?? new FileSummary();

            foreach (self::declaredBy($fact) as $declared) {
                array_push($reached, $declared, ...($this->links[$declared] ?? []));
            }

            array_push($reached, ...$fact->serves);
        }

        // A class the code does not declare, such as a library's Option or Request, would reach nearly every file.
        return array_values(array_filter(array_unique($reached), fn (string $name): bool => $this->isDeclared($name)));
    }

    /**
     * Whether a file of the code declares the class, defines the route or creates the table.
     */
    private function isDeclared(string $name): bool
    {
        return isset($this->declared[$name]);
    }

    /**
     * The classes the changed files start the walk from; a removed file stands for every named class of its name.
     *
     * @param  list<string>  $changedFiles
     * @param  list<string>  $existing  the changed files the index holds
     * @param  string  $root
     * @return list<string>
     */
    public function startingClassesOf(array $changedFiles, array $existing, string $root): array
    {
        $removedNames = array_map(
            fn (string $file): string => '\\'.basename($file, '.php'),
            array_filter($changedFiles, fn (string $file): bool => str_ends_with($file, '.php') && ! is_file("{$root}/{$file}")),
        );

        $removed = array_filter(
            array_keys($this->users),
            fn (string $class): bool => array_any($removedNames, fn (string $name): bool => str_ends_with('\\'.$class, $name)),
        );

        return array_values(array_unique([...$this->classesReachedThrough($existing), ...$removed]));
    }

    /**
     * What a file declares to the walk: its classes, the route names it defines and, for a migration, its tables.
     *
     * @param  FileSummary  $fact
     * @return list<string>
     */
    private static function declaredBy(FileSummary $fact): array
    {
        $isModel = $fact->tables !== [] && $fact->declares !== [];

        return [
            ...$fact->declares,
            ...array_map(fn (string $route): string => self::ROUTE.$route, $fact->definesRoutes),
            ...($isModel ? [] : array_map(fn (string $table): string => self::TABLE.$table, $fact->tables)),
        ];
    }

    /**
     * What a file names to the walk: its classes, the route names it asks for and, for a model, the table it maps.
     *
     * @param  FileSummary  $fact
     * @return list<string>
     */
    private static function namedBy(FileSummary $fact): array
    {
        $isModel = $fact->tables !== [] && $fact->declares !== [];

        return [
            ...$fact->names,
            ...array_map(fn (string $route): string => self::ROUTE.$route, $fact->usesRoutes),
            ...($isModel ? array_map(fn (string $table): string => self::TABLE.$table, $fact->tables) : []),
            ...array_map(fn (string $key): string => self::CONFIG.$key, $fact->configKeys),
        ];
    }
}
