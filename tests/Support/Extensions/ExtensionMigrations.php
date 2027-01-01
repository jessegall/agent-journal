<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Extensions\Trial\DatabaseShape;
use App\Engine\Extensions\Trial\ShapeChange;
use App\Engine\Extensions\Trial\ShapeObject;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Tests\Support\AffectedTests\ExtensionPackage;

/**
 * Runs the migrations of an extension on a database and says which changes the trial of an install would refuse.
 */
final class ExtensionMigrations
{
    /**
     * The statements each migration ran, with the line of the migration that ran it.
     *
     * @var array<string, list<array{string, int}>>
     */
    private array $statements = [];

    /**
     * The migration that is running; empty between two.
     */
    private string $running = '';

    public function __construct(
        private readonly ExtensionPackage $package,
        private readonly Connection $connection,
        private readonly Filesystem $files,
    ) {}

    /**
     * The migration files of the package, in the order they run.
     *
     * @return list<string>
     */
    public static function of(ExtensionPackage $package): array
    {
        $files = [
            ...glob("{$package->path}/database/migrations/*.php") ?: [],
            ...glob("{$package->path}/domain/*/database/migrations/*.php") ?: [],
        ];

        usort($files, static fn (string $first, string $second): int => basename($first) <=> basename($second));

        return $files;
    }

    /**
     * A line for each change that is not allowed, with the migration file and the line that made it.
     *
     * @return list<string>
     */
    public function refusals(): array
    {
        $this->watchStatements();

        $key = ExtensionName::of($this->package->name)->get()->key;
        $shape = new DatabaseShape();
        $before = $shape->of($this->connection);
        $previous = $before;
        $madeBy = [];

        foreach (self::of($this->package) as $path) {
            $this->running = $path;
            $this->files->getRequire($path)->up();
            $this->running = '';

            $current = $shape->of($this->connection);

            foreach (new ShapeChange($previous, $current, $key)->refusals() as $refusal) {
                $madeBy[$refusal] = $path;
            }

            $previous = $current;
        }

        $lines = [];

        foreach (new ShapeChange($before, $previous, $key)->refused() as $refusal => $object) {
            $line = __('core.engine.extensions.console.copy_comparer.compare.line', ['refusal' => $refusal]);

            $lines[] = isset($madeBy[$refusal]) ? "{$line} in {$this->placeOf($madeBy[$refusal], $object)}" : $line;
        }

        return $lines;
    }

    /**
     * Notes the line of the running migration for each statement, and lets an index be built inside a transaction.
     */
    private function watchStatements(): void
    {
        $this->connection->beforeExecuting(static function (string &$query): void {
            $query = str_replace('index concurrently ', 'index ', $query);
        });

        $this->connection->listen(function (QueryExecuted $query): void {
            $frame = array_find(
                debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS),
                fn (array $frame): bool => ($frame['file'] ?? '') === $this->running,
            );

            if ($frame !== null) {
                $this->statements[$this->running][] = [$query->sql, $frame['line']];
            }
        });
    }

    /**
     * The file from the root of the package, with the line that names the object or else ran the statement that does.
     */
    private function placeOf(string $path, ShapeObject $object): string
    {
        $file = Str::after($path, "{$this->package->path}/");
        $name = Str::before(Str::afterLast($object->name, '.'), '(');

        return $this->lineNaming($path, $name)
            ->map(static fn (int $line): string => "{$file}:{$line}")
            ->getOrElse($file);
    }

    /**
     * @return Option<int>
     */
    private function lineNaming(string $path, string $name): Option
    {
        $word = '/(?<![A-Za-z0-9_])'.preg_quote($name, '/').'(?![A-Za-z0-9_])/';

        foreach ($this->files->lines($path) as $index => $text) {
            if (preg_match($word, $text) === 1) {
                return new Some($index + 1);
            }
        }

        foreach ($this->statements[$path] ?? [] as [$sql, $line]) {
            if (preg_match($word, $sql) === 1) {
                return new Some($line);
            }
        }

        return new None();
    }
}
