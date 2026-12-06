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
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Resolvers\TaskWaitResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TaskWaitResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TaskWait>
 *
 * @phpstan-type TaskWaitRecordResult TaskWaitResolver<TaskWait>&RecordResolver<TaskWait>
 * @phpstan-type TaskWaitOptionResult TaskWaitResolver<Option<TaskWait>>&OptionResolver<TaskWait>
 * @phpstan-type TaskWaitCollectionResult TaskWaitResolver<Collection<int, TaskWait>>&CollectionResolver<TaskWait>
 * @phpstan-type TaskWaitPaginatorResult TaskWaitResolver<LengthAwarePaginator<int, TaskWait>>&PaginatorResolver<TaskWait>
 */
trait TaskWaitResolverMakers
{
    /**
     * @use ResolvesRecords<TaskWait, TaskWaitRecordResult, TaskWaitOptionResult, TaskWaitCollectionResult, TaskWaitPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>
     */
    protected static function scopeOneById(string $id): TaskWaitResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>
     */
    protected static function scopeOptionalById(string $id): TaskWaitResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>
     */
    protected static function scopeManyById(string ...$ids): TaskWaitResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TaskWaitResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TaskWait>): mixed) | RecordScope<TaskWait>  $scope
     * @return TaskWaitResolver<TaskWait> & RecordResolver<TaskWait>
     */
    public static function oneInScope(callable|RecordScope $scope): TaskWaitResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskWait>): mixed) | RecordScope<TaskWait>  $scope
     * @return TaskWaitResolver<Option<TaskWait>> & OptionResolver<TaskWait>
     */
    public static function optionalInScope(callable|RecordScope $scope): TaskWaitResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskWait>): mixed) | RecordScope<TaskWait>  $scope
     * @return TaskWaitResolver<Collection<int, TaskWait>> & CollectionResolver<TaskWait>
     */
    public static function manyInScope(callable|RecordScope $scope): TaskWaitResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskWait>): mixed) | RecordScope<TaskWait>  $scope
     * @return TaskWaitResolver<LengthAwarePaginator<int, TaskWait>> & PaginatorResolver<TaskWait>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TaskWaitResolver&PaginatorResolver {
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
     * A resolver of TaskWait records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TaskWait>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TaskWait>
     */
    public static function modelClass(): string
    {
        return TaskWait::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TaskWait::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TaskWait::class);
    }

    /**
     * @param  Closure(JournalBuilder<TaskWait>): TaskWait  $read
     * @return TaskWaitResolver<TaskWait>&RecordResolver<TaskWait>
     */
    protected static function makeRecord(Closure $read): TaskWaitResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TaskWaitResolver<TaskWait>
             *
             * @implements RecordResolver<TaskWait>
             */
            class extends TaskWaitResolver implements RecordResolver
            {
                final public function resolve(): TaskWait
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskWait>): Option<TaskWait>  $read
     * @return TaskWaitResolver<Option<TaskWait>>&OptionResolver<TaskWait>
     */
    protected static function makeOption(Closure $read): TaskWaitResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TaskWaitResolver<Option<TaskWait>>
             *
             * @implements OptionResolver<TaskWait>
             */
            class extends TaskWaitResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskWait>): Collection<int, TaskWait>  $read
     * @return TaskWaitResolver<Collection<int, TaskWait>>&CollectionResolver<TaskWait>
     */
    protected static function makeCollection(Closure $read): TaskWaitResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TaskWaitResolver<Collection<int, TaskWait>>
             *
             * @implements CollectionResolver<TaskWait>
             */
            class extends TaskWaitResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskWait>): LengthAwarePaginator<int, TaskWait>  $read
     * @return TaskWaitResolver<LengthAwarePaginator<int, TaskWait>>&PaginatorResolver<TaskWait>
     */
    protected static function makePaginator(Closure $read): TaskWaitResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TaskWaitResolver<LengthAwarePaginator<int, TaskWait>>
             *
             * @implements PaginatorResolver<TaskWait>
             */
            class extends TaskWaitResolver implements PaginatorResolver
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
        $query = $this->readQuery(TaskWait::query());

        return $this->readFrom($query);
    }
}
