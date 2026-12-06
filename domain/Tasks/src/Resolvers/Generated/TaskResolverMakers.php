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
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TaskResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Task>
 *
 * @phpstan-type TaskRecordResult TaskResolver<Task>&RecordResolver<Task>
 * @phpstan-type TaskOptionResult TaskResolver<Option<Task>>&OptionResolver<Task>
 * @phpstan-type TaskCollectionResult TaskResolver<Collection<int, Task>>&CollectionResolver<Task>
 * @phpstan-type TaskPaginatorResult TaskResolver<LengthAwarePaginator<int, Task>>&PaginatorResolver<Task>
 */
trait TaskResolverMakers
{
    /**
     * @use ResolvesRecords<Task, TaskRecordResult, TaskOptionResult, TaskCollectionResult, TaskPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TaskResolver<Task> & RecordResolver<Task>
     */
    protected static function scopeOneById(string $id): TaskResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskResolver<Option<Task>> & OptionResolver<Task>
     */
    protected static function scopeOptionalById(string $id): TaskResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TaskResolver<Collection<int, Task>> & CollectionResolver<Task>
     */
    protected static function scopeManyById(string ...$ids): TaskResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TaskResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Task>): mixed) | RecordScope<Task>  $scope
     * @return TaskResolver<Task> & RecordResolver<Task>
     */
    public static function oneInScope(callable|RecordScope $scope): TaskResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Task>): mixed) | RecordScope<Task>  $scope
     * @return TaskResolver<Option<Task>> & OptionResolver<Task>
     */
    public static function optionalInScope(callable|RecordScope $scope): TaskResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Task>): mixed) | RecordScope<Task>  $scope
     * @return TaskResolver<Collection<int, Task>> & CollectionResolver<Task>
     */
    public static function manyInScope(callable|RecordScope $scope): TaskResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Task>): mixed) | RecordScope<Task>  $scope
     * @return TaskResolver<LengthAwarePaginator<int, Task>> & PaginatorResolver<Task>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TaskResolver&PaginatorResolver {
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
     * A resolver of Task records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Task>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Task>
     */
    public static function modelClass(): string
    {
        return Task::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Task::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Task::class);
    }

    /**
     * @param  Closure(JournalBuilder<Task>): Task  $read
     * @return TaskResolver<Task>&RecordResolver<Task>
     */
    protected static function makeRecord(Closure $read): TaskResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TaskResolver<Task>
             *
             * @implements RecordResolver<Task>
             */
            class extends TaskResolver implements RecordResolver
            {
                final public function resolve(): Task
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Task>): Option<Task>  $read
     * @return TaskResolver<Option<Task>>&OptionResolver<Task>
     */
    protected static function makeOption(Closure $read): TaskResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TaskResolver<Option<Task>>
             *
             * @implements OptionResolver<Task>
             */
            class extends TaskResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Task>): Collection<int, Task>  $read
     * @return TaskResolver<Collection<int, Task>>&CollectionResolver<Task>
     */
    protected static function makeCollection(Closure $read): TaskResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TaskResolver<Collection<int, Task>>
             *
             * @implements CollectionResolver<Task>
             */
            class extends TaskResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Task>): LengthAwarePaginator<int, Task>  $read
     * @return TaskResolver<LengthAwarePaginator<int, Task>>&PaginatorResolver<Task>
     */
    protected static function makePaginator(Closure $read): TaskResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TaskResolver<LengthAwarePaginator<int, Task>>
             *
             * @implements PaginatorResolver<Task>
             */
            class extends TaskResolver implements PaginatorResolver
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
        $query = $this->readQuery(Task::query());

        return $this->readFrom($query);
    }
}
