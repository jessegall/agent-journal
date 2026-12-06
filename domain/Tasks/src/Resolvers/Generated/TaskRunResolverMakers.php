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
use Domain\Tasks\Models\TaskRun;
use Domain\Tasks\Resolvers\TaskRunResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TaskRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TaskRun>
 *
 * @phpstan-type TaskRunRecordResult TaskRunResolver<TaskRun>&RecordResolver<TaskRun>
 * @phpstan-type TaskRunOptionResult TaskRunResolver<Option<TaskRun>>&OptionResolver<TaskRun>
 * @phpstan-type TaskRunCollectionResult TaskRunResolver<Collection<int, TaskRun>>&CollectionResolver<TaskRun>
 * @phpstan-type TaskRunPaginatorResult TaskRunResolver<LengthAwarePaginator<int, TaskRun>>&PaginatorResolver<TaskRun>
 */
trait TaskRunResolverMakers
{
    /**
     * @use ResolvesRecords<TaskRun, TaskRunRecordResult, TaskRunOptionResult, TaskRunCollectionResult, TaskRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TaskRunResolver<TaskRun> & RecordResolver<TaskRun>
     */
    protected static function scopeOneById(string $id): TaskRunResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return TaskRunResolver<Option<TaskRun>> & OptionResolver<TaskRun>
     */
    protected static function scopeOptionalById(string $id): TaskRunResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return TaskRunResolver<Collection<int, TaskRun>> & CollectionResolver<TaskRun>
     */
    protected static function scopeManyById(string ...$ids): TaskRunResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return TaskRunResolver<LengthAwarePaginator<int, TaskRun>> & PaginatorResolver<TaskRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TaskRunResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<TaskRun>): mixed) | RecordScope<TaskRun>  $scope
     * @return TaskRunResolver<TaskRun> & RecordResolver<TaskRun>
     */
    public static function oneInScope(callable|RecordScope $scope): TaskRunResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskRun>): mixed) | RecordScope<TaskRun>  $scope
     * @return TaskRunResolver<Option<TaskRun>> & OptionResolver<TaskRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): TaskRunResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskRun>): mixed) | RecordScope<TaskRun>  $scope
     * @return TaskRunResolver<Collection<int, TaskRun>> & CollectionResolver<TaskRun>
     */
    public static function manyInScope(callable|RecordScope $scope): TaskRunResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskRun>): mixed) | RecordScope<TaskRun>  $scope
     * @return TaskRunResolver<LengthAwarePaginator<int, TaskRun>> & PaginatorResolver<TaskRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TaskRunResolver&PaginatorResolver {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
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
     * A resolver of TaskRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TaskRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TaskRun>
     */
    public static function modelClass(): string
    {
        return TaskRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TaskRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TaskRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<TaskRun>): TaskRun  $read
     * @return TaskRunResolver<TaskRun>&RecordResolver<TaskRun>
     */
    protected static function makeRecord(Closure $read): TaskRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TaskRunResolver<TaskRun>
             *
             * @implements RecordResolver<TaskRun>
             */
            class extends TaskRunResolver implements RecordResolver
            {
                final public function resolve(): TaskRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskRun>): Option<TaskRun>  $read
     * @return TaskRunResolver<Option<TaskRun>>&OptionResolver<TaskRun>
     */
    protected static function makeOption(Closure $read): TaskRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TaskRunResolver<Option<TaskRun>>
             *
             * @implements OptionResolver<TaskRun>
             */
            class extends TaskRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskRun>): Collection<int, TaskRun>  $read
     * @return TaskRunResolver<Collection<int, TaskRun>>&CollectionResolver<TaskRun>
     */
    protected static function makeCollection(Closure $read): TaskRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TaskRunResolver<Collection<int, TaskRun>>
             *
             * @implements CollectionResolver<TaskRun>
             */
            class extends TaskRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskRun>): LengthAwarePaginator<int, TaskRun>  $read
     * @return TaskRunResolver<LengthAwarePaginator<int, TaskRun>>&PaginatorResolver<TaskRun>
     */
    protected static function makePaginator(Closure $read): TaskRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TaskRunResolver<LengthAwarePaginator<int, TaskRun>>
             *
             * @implements PaginatorResolver<TaskRun>
             */
            class extends TaskRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(TaskRun::query());

        return $this->readFrom($query);
    }
}
