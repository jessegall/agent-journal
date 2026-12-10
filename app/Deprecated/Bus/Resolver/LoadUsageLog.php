<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Resolver;

use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Writes, after each handler runs in the tests, whether each relationship its #[Load] names was read; a load no run
 * ever reads is listed by php tools/refactor unread-loads.
 *
 * @deprecated
 */
final readonly class LoadUsageLog
{
    public const string FOLDER = 'storage/framework/testing/load-usage';

    /**
     * @param  Option<string>  $folder  the project folder each process writes its lines to; none when the log is off
     */
    public function __construct(private FileService $files, private Option $folder) {}

    /**
     * @param  class-string  $handler
     * @param  array<string, Resolver<mixed>>  $readers  the handler's readers by parameter name
     */
    public function record(string $handler, array $readers): void
    {
        if ($this->folder->isEmpty()) {
            return;
        }

        $lines = self::handlerLines($handler, $readers);
        $this->write($lines);
    }

    /**
     * The lines of every reader of the handler that names a #[Load].
     *
     * @param  class-string  $handler
     * @param  array<string, Resolver<mixed>>  $readers
     * @return list<string>
     */
    private static function handlerLines(string $handler, array $readers): array
    {
        $lines = [];

        foreach (self::parametersOf($handler) as $parameter) {
            $load = $parameter->attributes(Load::class)->first();
            $name = $parameter->name();

            if (self::hasLoadReader($load, $name, $readers)) {
                $lines = [
                    ...$lines,
                    ...self::usageLines($handler, $name, $load->get(), $readers[$name]),
                ];
            }
        }

        return $lines;
    }

    /**
     * @param  list<string>  $lines
     */
    private function write(array $lines): void
    {
        if (! $this->hasLoggedReads($lines)) {
            return;
        }

        $folder = FilePath::in(RootFolder::Project, $this->folder->get());

        if (! $this->files->isFolder($folder)) {
            $this->files->makeFolder($folder, Permission::Shared);
        }

        $file = $folder->child(getmypid().'.txt');

        $text = implode("\n", $lines)."\n";
        $this->files->append($file, $text);
    }

    /**
     * @param  class-string  $handler
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(string $handler): array
    {
        $constructor = Reflector::of($handler)->constructor();

        if ($constructor->isDefined()) {
            return $constructor->get()->parameters();
        }

        return [];
    }

    /**
     * One line per loaded relationship of a reader that was read: the handler, the parameter, the relationship and
     * whether any of its records read it.
     *
     * @param  class-string  $handler
     * @param  Resolver<mixed>  $reader
     * @return list<string>
     */
    private static function usageLines(string $handler, string $parameter, Load $load, Resolver $reader): array
    {
        if (! self::isAbstractResolver($reader)) {
            return [];
        }

        $records = self::loadedModelsOf($reader->resolvedValue());

        if (! self::hasRecords($records)) {
            return [];
        }

        $lines = [];

        foreach ($load->relationships as $relationship) {
            $usage = self::isReadOnAny($records, $relationship) ? 'read' : 'unread';
            $lines[] = "{$handler}\t{$parameter}\t{$relationship}\t{$usage}";
        }

        return $lines;
    }

    /**
     * The records a reader gave, whatever shape it gave them in; none when it was never read.
     *
     * @param  Option<mixed>  $value
     * @return list<JournalModel>
     */
    private static function loadedModelsOf(Option $value): array
    {
        if ($value->isEmpty()) {
            return [];
        }

        $resolved = $value->get();

        if (self::isOption($resolved)) {
            return self::loadedModelsOf($resolved);
        }

        $records = match (true) {
            $resolved instanceof Model => [$resolved],
            $resolved instanceof Collection => $resolved->all(),
            $resolved instanceof AbstractPaginator => $resolved->items(),
            default => [],
        };

        return array_values(array_filter($records, self::recordsReads(...)));
    }

    private static function recordsReads(mixed $record): bool
    {
        return $record instanceof JournalModel;
    }

    /**
     * @param  list<JournalModel>  $records
     */
    private static function isReadOnAny(array $records, string $relationship): bool
    {
        foreach ($records as $record) {
            if ($record->hasReadRelationship($relationship)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Resolver<*>  $reader
     *
     * @phpstan-assert-if-true AbstractResolver<*> $reader
     */
    private static function isAbstractResolver(Resolver $reader): bool
    {
        return $reader instanceof AbstractResolver;
    }

    /** @phpstan-assert-if-true Option<mixed> $resolved */
    private static function isOption(mixed $resolved): bool
    {
        return $resolved instanceof Option;
    }

    /**
     * @param  array<array-key, mixed>  $lines
     *
     * @phpstan-assert-if-true !array{} $lines
     */
    private function hasLoggedReads(array $lines): bool
    {
        return $lines !== [];
    }

    /**
     * @param  array<array-key, mixed>  $records
     *
     * @phpstan-assert-if-true !array{} $records
     */
    private static function hasRecords(array $records): bool
    {
        return $records !== [];
    }

    /**
     * @param  \PhpOption\Option<*>  $load
     * @param  array<array-key, mixed>  $readers
     */
    private static function hasLoadReader(Option $load, string $name, array $readers): bool
    {
        return $load->isDefined() && array_key_exists($name, $readers);
    }
}
