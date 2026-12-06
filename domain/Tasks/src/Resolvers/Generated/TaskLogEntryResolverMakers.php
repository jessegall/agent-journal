<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\RecordPage;
use Closure;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Resolvers\TaskLogEntryResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TaskLogEntryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TaskLogEntry>
 *
 * @phpstan-type TaskLogEntryRecordResult TaskLogEntryResolver<TaskLogEntry>&RecordResolver<TaskLogEntry>
 * @phpstan-type TaskLogEntryOptionResult TaskLogEntryResolver<Option<TaskLogEntry>>&OptionResolver<TaskLogEntry>
 * @phpstan-type TaskLogEntryCollectionResult TaskLogEntryResolver<Collection<int, TaskLogEntry>>&CollectionResolver<TaskLogEntry>
 * @phpstan-type TaskLogEntryPaginatorResult TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>>&PaginatorResolver<TaskLogEntry>
 */
trait TaskLogEntryResolverMakers
{
    /**
     * @use ResolvesRecords<TaskLogEntry, TaskLogEntryRecordResult, TaskLogEntryOptionResult, TaskLogEntryCollectionResult, TaskLogEntryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>
     */
    protected static function scopeOneById(string $id): TaskLogEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>
     */
    protected static function scopeOptionalById(string $id): TaskLogEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>
     */
    protected static function scopeManyById(string ...$ids): TaskLogEntryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TaskLogEntryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TaskLogEntry>): mixed) | RecordScope<TaskLogEntry>  $scope
     * @return TaskLogEntryResolver<TaskLogEntry> & RecordResolver<TaskLogEntry>
     */
    public static function oneInScope(callable|RecordScope $scope): TaskLogEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskLogEntry>): mixed) | RecordScope<TaskLogEntry>  $scope
     * @return TaskLogEntryResolver<Option<TaskLogEntry>> & OptionResolver<TaskLogEntry>
     */
    public static function optionalInScope(callable|RecordScope $scope): TaskLogEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskLogEntry>): mixed) | RecordScope<TaskLogEntry>  $scope
     * @return TaskLogEntryResolver<Collection<int, TaskLogEntry>> & CollectionResolver<TaskLogEntry>
     */
    public static function manyInScope(callable|RecordScope $scope): TaskLogEntryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskLogEntry>): mixed) | RecordScope<TaskLogEntry>  $scope
     * @return TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>> & PaginatorResolver<TaskLogEntry>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TaskLogEntryResolver&PaginatorResolver {
        $resolver = self::makePaginator(self::pageInScopeReader($page, $scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * The ids as the records hold them: lower-case, in their order.
     *
     * @param  array<string>  $ids
     * @return list<string>
     */
    private static function keysOf(array $ids): array
    {
        return array_values(array_map(strtolower(...), $ids));
    }

    /**
     * A resolver of TaskLogEntry records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TaskLogEntry>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TaskLogEntry>
     */
    public static function modelClass(): string
    {
        return TaskLogEntry::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TaskLogEntry::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TaskLogEntry::class);
    }

    /**
     * @param  Closure(JournalBuilder<TaskLogEntry>): TaskLogEntry  $read
     * @return TaskLogEntryResolver<TaskLogEntry>&RecordResolver<TaskLogEntry>
     */
    protected static function makeRecord(Closure $read): TaskLogEntryResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TaskLogEntryResolver<TaskLogEntry>
             *
             * @implements RecordResolver<TaskLogEntry>
             */
            class extends TaskLogEntryResolver implements RecordResolver
            {
                final public function resolve(): TaskLogEntry
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskLogEntry>): Option<TaskLogEntry>  $read
     * @return TaskLogEntryResolver<Option<TaskLogEntry>>&OptionResolver<TaskLogEntry>
     */
    protected static function makeOption(Closure $read): TaskLogEntryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TaskLogEntryResolver<Option<TaskLogEntry>>
             *
             * @implements OptionResolver<TaskLogEntry>
             */
            class extends TaskLogEntryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskLogEntry>): Collection<int, TaskLogEntry>  $read
     * @return TaskLogEntryResolver<Collection<int, TaskLogEntry>>&CollectionResolver<TaskLogEntry>
     */
    protected static function makeCollection(Closure $read): TaskLogEntryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TaskLogEntryResolver<Collection<int, TaskLogEntry>>
             *
             * @implements CollectionResolver<TaskLogEntry>
             */
            class extends TaskLogEntryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskLogEntry>): LengthAwarePaginator<int, TaskLogEntry>  $read
     * @return TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>>&PaginatorResolver<TaskLogEntry>
     */
    protected static function makePaginator(Closure $read): TaskLogEntryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TaskLogEntryResolver<LengthAwarePaginator<int, TaskLogEntry>>
             *
             * @implements PaginatorResolver<TaskLogEntry>
             */
            class extends TaskLogEntryResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @return Resolver<T>
     */
    protected function delegate(): Resolver
    {
        return new CallbackResolver($this->readVisible(...));
    }

    /**
     * @return T
     */
    private function readVisible(): mixed
    {
        $query = $this->readQuery(TaskLogEntry::query());

        return $this->readFrom($query);
    }
}
