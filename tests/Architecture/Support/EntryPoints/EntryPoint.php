<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

/**
 * One way into the journal, by its name in the test attribute that names it, and where its test belongs: the test file
 * of a command, state or middleware, or the folder of a route, tool or hook moment's tests.
 */
final readonly class EntryPoint
{
    public function __construct(public EntryType $type, public string $name, public string $testLocation) {}

    /**
     * The folder of this type's tests in core or in the domain the class belongs to.
     */
    public static function folderOf(string $class, EntryType $type): string
    {
        return preg_match('/^Domain\\\\([^\\\\]+)\\\\/', $class, $domain) === 1
            ? "domain/{$domain[1]}/tests/{$type->folder()}"
            : "tests/{$type->folder()}";
    }

    /**
     * Whether a test file sits where this entry's test belongs: at its type's path in core's tests or in a domain's,
     * since a test sits where the records it works on are, and the tests boundary decides which domains it may name.
     */
    public function isTestLocation(string $file): bool
    {
        $testPath = self::withoutDomain($file);
        $location = self::withoutDomain($this->testLocation);

        return $this->type->hasTestFile() ? $testPath === $location : str_starts_with($testPath, "{$location}/");
    }

    private static function withoutDomain(string $path): string
    {
        return (string) preg_replace('#^domain/[^/]+/#', '', $path);
    }
}
