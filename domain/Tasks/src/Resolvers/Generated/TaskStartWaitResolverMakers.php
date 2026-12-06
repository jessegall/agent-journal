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
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Resolvers\TaskStartWaitResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TaskStartWaitResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TaskStartWait>
 *
 * @phpstan-type TaskStartWaitRecordResult TaskStartWaitResolver<TaskStartWait>&RecordResolver<TaskStartWait>
 * @phpstan-type TaskStartWaitOptionResult TaskStartWaitResolver<Option<TaskStartWait>>&OptionResolver<TaskStartWait>
 * @phpstan-type TaskStartWaitCollectionResult TaskStartWaitResolver<Collection<int, TaskStartWait>>&CollectionResolver<TaskStartWait>
 * @phpstan-type TaskStartWaitPaginatorResult TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>>&PaginatorResolver<TaskStartWait>
 */
trait TaskStartWaitResolverMakers
{
    /**
     * @use ResolvesRecords<TaskStartWait, TaskStartWaitRecordResult, TaskStartWaitOptionResult, TaskStartWaitCollectionResult, TaskStartWaitPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TaskStartWaitResolver<TaskStartWait> & RecordResolver<TaskStartWait>
     */
    protected static function scopeOneById(string $id): TaskStartWaitResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskStartWaitResolver<Option<TaskStartWait>> & OptionResolver<TaskStartWait>
     */
    protected static function scopeOptionalById(string $id): TaskStartWaitResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskStartWaitResolver<Collection<int, TaskStartWait>> & CollectionResolver<TaskStartWait>
     */
    protected static function scopeManyById(string ...$ids): TaskStartWaitResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>> & PaginatorResolver<TaskStartWait>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TaskStartWaitResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TaskStartWait>): mixed) | RecordScope<TaskStartWait>  $scope
     * @return TaskStartWaitResolver<TaskStartWait> & RecordResolver<TaskStartWait>
     */
    public static function oneInScope(callable|RecordScope $scope): TaskStartWaitResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskStartWait>): mixed) | RecordScope<TaskStartWait>  $scope
     * @return TaskStartWaitResolver<Option<TaskStartWait>> & OptionResolver<TaskStartWait>
     */
    public static function optionalInScope(callable|RecordScope $scope): TaskStartWaitResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskStartWait>): mixed) | RecordScope<TaskStartWait>  $scope
     * @return TaskStartWaitResolver<Collection<int, TaskStartWait>> & CollectionResolver<TaskStartWait>
     */
    public static function manyInScope(callable|RecordScope $scope): TaskStartWaitResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskStartWait>): mixed) | RecordScope<TaskStartWait>  $scope
     * @return TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>> & PaginatorResolver<TaskStartWait>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TaskStartWaitResolver&PaginatorResolver {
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
     * A resolver of TaskStartWait records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TaskStartWait>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TaskStartWait>
     */
    public static function modelClass(): string
    {
        return TaskStartWait::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TaskStartWait::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TaskStartWait::class);
    }

    /**
     * @param  Closure(JournalBuilder<TaskStartWait>): TaskStartWait  $read
     * @return TaskStartWaitResolver<TaskStartWait>&RecordResolver<TaskStartWait>
     */
    protected static function makeRecord(Closure $read): TaskStartWaitResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TaskStartWaitResolver<TaskStartWait>
             *
             * @implements RecordResolver<TaskStartWait>
             */
            class extends TaskStartWaitResolver implements RecordResolver
            {
                final public function resolve(): TaskStartWait
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskStartWait>): Option<TaskStartWait>  $read
     * @return TaskStartWaitResolver<Option<TaskStartWait>>&OptionResolver<TaskStartWait>
     */
    protected static function makeOption(Closure $read): TaskStartWaitResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TaskStartWaitResolver<Option<TaskStartWait>>
             *
             * @implements OptionResolver<TaskStartWait>
             */
            class extends TaskStartWaitResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskStartWait>): Collection<int, TaskStartWait>  $read
     * @return TaskStartWaitResolver<Collection<int, TaskStartWait>>&CollectionResolver<TaskStartWait>
     */
    protected static function makeCollection(Closure $read): TaskStartWaitResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TaskStartWaitResolver<Collection<int, TaskStartWait>>
             *
             * @implements CollectionResolver<TaskStartWait>
             */
            class extends TaskStartWaitResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskStartWait>): LengthAwarePaginator<int, TaskStartWait>  $read
     * @return TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>>&PaginatorResolver<TaskStartWait>
     */
    protected static function makePaginator(Closure $read): TaskStartWaitResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TaskStartWaitResolver<LengthAwarePaginator<int, TaskStartWait>>
             *
             * @implements PaginatorResolver<TaskStartWait>
             */
            class extends TaskStartWaitResolver implements PaginatorResolver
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
        $query = $this->readQuery(TaskStartWait::query());

        return $this->readFrom($query);
    }
}
