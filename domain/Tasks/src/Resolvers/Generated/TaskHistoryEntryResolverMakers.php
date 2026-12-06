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
use Domain\Tasks\Models\TaskHistoryEntry;
use Domain\Tasks\Resolvers\TaskHistoryEntryResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TaskHistoryEntryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TaskHistoryEntry>
 *
 * @phpstan-type TaskHistoryEntryRecordResult TaskHistoryEntryResolver<TaskHistoryEntry>&RecordResolver<TaskHistoryEntry>
 * @phpstan-type TaskHistoryEntryOptionResult TaskHistoryEntryResolver<Option<TaskHistoryEntry>>&OptionResolver<TaskHistoryEntry>
 * @phpstan-type TaskHistoryEntryCollectionResult TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>>&CollectionResolver<TaskHistoryEntry>
 * @phpstan-type TaskHistoryEntryPaginatorResult TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>>&PaginatorResolver<TaskHistoryEntry>
 */
trait TaskHistoryEntryResolverMakers
{
    /**
     * @use ResolvesRecords<TaskHistoryEntry, TaskHistoryEntryRecordResult, TaskHistoryEntryOptionResult, TaskHistoryEntryCollectionResult, TaskHistoryEntryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TaskHistoryEntryResolver<TaskHistoryEntry> & RecordResolver<TaskHistoryEntry>
     */
    protected static function scopeOneById(string $id): TaskHistoryEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskHistoryEntryResolver<Option<TaskHistoryEntry>> & OptionResolver<TaskHistoryEntry>
     */
    protected static function scopeOptionalById(string $id): TaskHistoryEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>> & CollectionResolver<TaskHistoryEntry>
     */
    protected static function scopeManyById(string ...$ids): TaskHistoryEntryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>> & PaginatorResolver<TaskHistoryEntry>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TaskHistoryEntryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TaskHistoryEntry>): mixed) | RecordScope<TaskHistoryEntry>  $scope
     * @return TaskHistoryEntryResolver<TaskHistoryEntry> & RecordResolver<TaskHistoryEntry>
     */
    public static function oneInScope(callable|RecordScope $scope): TaskHistoryEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskHistoryEntry>): mixed) | RecordScope<TaskHistoryEntry>  $scope
     * @return TaskHistoryEntryResolver<Option<TaskHistoryEntry>> & OptionResolver<TaskHistoryEntry>
     */
    public static function optionalInScope(callable|RecordScope $scope): TaskHistoryEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskHistoryEntry>): mixed) | RecordScope<TaskHistoryEntry>  $scope
     * @return TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>> & CollectionResolver<TaskHistoryEntry>
     */
    public static function manyInScope(callable|RecordScope $scope): TaskHistoryEntryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskHistoryEntry>): mixed) | RecordScope<TaskHistoryEntry>  $scope
     * @return TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>> & PaginatorResolver<TaskHistoryEntry>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TaskHistoryEntryResolver&PaginatorResolver {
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
     * A resolver of TaskHistoryEntry records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TaskHistoryEntry>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TaskHistoryEntry>
     */
    public static function modelClass(): string
    {
        return TaskHistoryEntry::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TaskHistoryEntry::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TaskHistoryEntry::class);
    }

    /**
     * @param  Closure(JournalBuilder<TaskHistoryEntry>): TaskHistoryEntry  $read
     * @return TaskHistoryEntryResolver<TaskHistoryEntry>&RecordResolver<TaskHistoryEntry>
     */
    protected static function makeRecord(Closure $read): TaskHistoryEntryResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TaskHistoryEntryResolver<TaskHistoryEntry>
             *
             * @implements RecordResolver<TaskHistoryEntry>
             */
            class extends TaskHistoryEntryResolver implements RecordResolver
            {
                final public function resolve(): TaskHistoryEntry
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskHistoryEntry>): Option<TaskHistoryEntry>  $read
     * @return TaskHistoryEntryResolver<Option<TaskHistoryEntry>>&OptionResolver<TaskHistoryEntry>
     */
    protected static function makeOption(Closure $read): TaskHistoryEntryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TaskHistoryEntryResolver<Option<TaskHistoryEntry>>
             *
             * @implements OptionResolver<TaskHistoryEntry>
             */
            class extends TaskHistoryEntryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskHistoryEntry>): Collection<int, TaskHistoryEntry>  $read
     * @return TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>>&CollectionResolver<TaskHistoryEntry>
     */
    protected static function makeCollection(Closure $read): TaskHistoryEntryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TaskHistoryEntryResolver<Collection<int, TaskHistoryEntry>>
             *
             * @implements CollectionResolver<TaskHistoryEntry>
             */
            class extends TaskHistoryEntryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskHistoryEntry>): LengthAwarePaginator<int, TaskHistoryEntry>  $read
     * @return TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>>&PaginatorResolver<TaskHistoryEntry>
     */
    protected static function makePaginator(Closure $read): TaskHistoryEntryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TaskHistoryEntryResolver<LengthAwarePaginator<int, TaskHistoryEntry>>
             *
             * @implements PaginatorResolver<TaskHistoryEntry>
             */
            class extends TaskHistoryEntryResolver implements PaginatorResolver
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
        $query = $this->readQuery(TaskHistoryEntry::query());

        return $this->readFrom($query);
    }
}
