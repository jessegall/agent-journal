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
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Resolvers\TaskCheckResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TaskCheckResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TaskCheck>
 *
 * @phpstan-type TaskCheckRecordResult TaskCheckResolver<TaskCheck>&RecordResolver<TaskCheck>
 * @phpstan-type TaskCheckOptionResult TaskCheckResolver<Option<TaskCheck>>&OptionResolver<TaskCheck>
 * @phpstan-type TaskCheckCollectionResult TaskCheckResolver<Collection<int, TaskCheck>>&CollectionResolver<TaskCheck>
 * @phpstan-type TaskCheckPaginatorResult TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>>&PaginatorResolver<TaskCheck>
 */
trait TaskCheckResolverMakers
{
    /**
     * @use ResolvesRecords<TaskCheck, TaskCheckRecordResult, TaskCheckOptionResult, TaskCheckCollectionResult, TaskCheckPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>
     */
    protected static function scopeOneById(string $id): TaskCheckResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>
     */
    protected static function scopeOptionalById(string $id): TaskCheckResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>
     */
    protected static function scopeManyById(string ...$ids): TaskCheckResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TaskCheckResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<TaskCheck>): mixed) | RecordScope<TaskCheck>  $scope
     * @return TaskCheckResolver<TaskCheck> & RecordResolver<TaskCheck>
     */
    public static function oneInScope(callable|RecordScope $scope): TaskCheckResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskCheck>): mixed) | RecordScope<TaskCheck>  $scope
     * @return TaskCheckResolver<Option<TaskCheck>> & OptionResolver<TaskCheck>
     */
    public static function optionalInScope(callable|RecordScope $scope): TaskCheckResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskCheck>): mixed) | RecordScope<TaskCheck>  $scope
     * @return TaskCheckResolver<Collection<int, TaskCheck>> & CollectionResolver<TaskCheck>
     */
    public static function manyInScope(callable|RecordScope $scope): TaskCheckResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TaskCheck>): mixed) | RecordScope<TaskCheck>  $scope
     * @return TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>> & PaginatorResolver<TaskCheck>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TaskCheckResolver&PaginatorResolver {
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
     * A resolver of TaskCheck records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TaskCheck>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TaskCheck>
     */
    public static function modelClass(): string
    {
        return TaskCheck::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TaskCheck::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TaskCheck::class);
    }

    /**
     * @param  Closure(JournalBuilder<TaskCheck>): TaskCheck  $read
     * @return TaskCheckResolver<TaskCheck>&RecordResolver<TaskCheck>
     */
    protected static function makeRecord(Closure $read): TaskCheckResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TaskCheckResolver<TaskCheck>
             *
             * @implements RecordResolver<TaskCheck>
             */
            class extends TaskCheckResolver implements RecordResolver
            {
                final public function resolve(): TaskCheck
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskCheck>): Option<TaskCheck>  $read
     * @return TaskCheckResolver<Option<TaskCheck>>&OptionResolver<TaskCheck>
     */
    protected static function makeOption(Closure $read): TaskCheckResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TaskCheckResolver<Option<TaskCheck>>
             *
             * @implements OptionResolver<TaskCheck>
             */
            class extends TaskCheckResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskCheck>): Collection<int, TaskCheck>  $read
     * @return TaskCheckResolver<Collection<int, TaskCheck>>&CollectionResolver<TaskCheck>
     */
    protected static function makeCollection(Closure $read): TaskCheckResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TaskCheckResolver<Collection<int, TaskCheck>>
             *
             * @implements CollectionResolver<TaskCheck>
             */
            class extends TaskCheckResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TaskCheck>): LengthAwarePaginator<int, TaskCheck>  $read
     * @return TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>>&PaginatorResolver<TaskCheck>
     */
    protected static function makePaginator(Closure $read): TaskCheckResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TaskCheckResolver<LengthAwarePaginator<int, TaskCheck>>
             *
             * @implements PaginatorResolver<TaskCheck>
             */
            class extends TaskCheckResolver implements PaginatorResolver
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
        $query = $this->readQuery(TaskCheck::query());

        return $this->readFrom($query);
    }
}
