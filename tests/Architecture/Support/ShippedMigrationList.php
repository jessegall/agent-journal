<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The list of the migrations that were shipped, each on a line with the digest of its code before its file name.
 */
final readonly class ShippedMigrationList
{
    /**
     * The path of the list from the project.
     */
    public const string PATH = 'tests/Architecture/shipped-migrations.txt';

    /**
     * @param  array<string, string>  $digests  by the file name of the migration
     */
    private function __construct(private array $digests) {}

    /**
     * A list that names no migration.
     */
    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * The migrations the text of the list names.
     */
    public static function fromText(string $text): self
    {
        $digests = [];

        foreach (array_filter(explode("\n", $text)) as $line) {
            [$digest, $name] = explode(' ', $line, 2);

            $digests[$name] = $digest;
        }

        return new self($digests);
    }

    /**
     * Whether the file at the path is a migration of the app or a domain.
     */
    public static function isMigration(string $path): bool
    {
        return basename(dirname($path)) === 'migrations' && str_ends_with($path, '.php');
    }

    /**
     * Whether the list holds the migration at the path.
     */
    public function names(string $path): bool
    {
        return isset($this->digests[basename($path)]);
    }

    /**
     * Whether the migration has the same contents as when it shipped.
     */
    public function matchesFile(string $path): bool
    {
        return self::isMigration($path)
            && $this->names($path)
            && $this->digests[basename($path)] === sha1_file($path);
    }

    /**
     * The list with the migration of this code added; one it already names stays as it was shipped.
     */
    public function with(string $path, string $code): self
    {
        return new self([...[basename($path) => sha1($code)], ...$this->digests]);
    }

    /**
     * What is wrong with the migrations against the list: one that changed, one the list does not name, and one that is gone.
     *
     * @param  array<string, string>  $digests  by the path of each migration from the project
     * @return list<string>
     */
    public function faultsOf(array $digests): array
    {
        $faults = [];

        foreach ($digests as $path => $digest) {
            $shipped = $this->digests[basename($path)] ?? null;

            if ($shipped === null) {
                $faults[] = "{$path}: is not listed yet";
            } elseif ($shipped !== $digest) {
                $faults[] = "{$path}: changed after it was shipped";
            }
        }

        $present = array_map(basename(...), array_keys($digests));

        foreach (array_diff(array_keys($this->digests), $present) as $name) {
            $faults[] = "{$name}: is gone or has another name";
        }

        return $faults;
    }

    /**
     * The list as its file holds it, in the order of the names.
     */
    public function text(): string
    {
        $digests = $this->digests;

        ksort($digests);

        $lines = array_map(
            static fn (string $digest, string $name): string => "{$digest} {$name}\n",
            $digests,
            array_keys($digests),
        );

        return implode('', $lines);
    }
}
