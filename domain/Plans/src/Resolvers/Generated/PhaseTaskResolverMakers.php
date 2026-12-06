<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers\Generated;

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
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of PhaseTaskResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<PhaseTask>
 *
 * @phpstan-type PhaseTaskRecordResult PhaseTaskResolver<PhaseTask>&RecordResolver<PhaseTask>
 * @phpstan-type PhaseTaskOptionResult PhaseTaskResolver<Option<PhaseTask>>&OptionResolver<PhaseTask>
 * @phpstan-type PhaseTaskCollectionResult PhaseTaskResolver<Collection<int, PhaseTask>>&CollectionResolver<PhaseTask>
 * @phpstan-type PhaseTaskPaginatorResult PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>>&PaginatorResolver<PhaseTask>
 */
trait PhaseTaskResolverMakers
{
    /**
     * @use ResolvesRecords<PhaseTask, PhaseTaskRecordResult, PhaseTaskOptionResult, PhaseTaskCollectionResult, PhaseTaskPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>
     */
    protected static function scopeOneById(string $id): PhaseTaskResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>
     */
    protected static function scopeOptionalById(string $id): PhaseTaskResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>
     */
    protected static function scopeManyById(string ...$ids): PhaseTaskResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PhaseTaskResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseTask>): mixed) | RecordScope<PhaseTask>  $scope
     * @return PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>
     */
    public static function oneInScope(callable|RecordScope $scope): PhaseTaskResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseTask>): mixed) | RecordScope<PhaseTask>  $scope
     * @return PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>
     */
    public static function optionalInScope(callable|RecordScope $scope): PhaseTaskResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseTask>): mixed) | RecordScope<PhaseTask>  $scope
     * @return PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>
     */
    public static function manyInScope(callable|RecordScope $scope): PhaseTaskResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PhaseTask>): mixed) | RecordScope<PhaseTask>  $scope
     * @return PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PhaseTaskResolver&PaginatorResolver {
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
     * A resolver of PhaseTask records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<PhaseTask>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<PhaseTask>
     */
    public static function modelClass(): string
    {
        return PhaseTask::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(PhaseTask::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(PhaseTask::class);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseTask>): PhaseTask  $read
     * @return PhaseTaskResolver<PhaseTask>&RecordResolver<PhaseTask>
     */
    protected static function makeRecord(Closure $read): PhaseTaskResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends PhaseTaskResolver<PhaseTask>
             *
             * @implements RecordResolver<PhaseTask>
             */
            class extends PhaseTaskResolver implements RecordResolver
            {
                final public function resolve(): PhaseTask
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseTask>): Option<PhaseTask>  $read
     * @return PhaseTaskResolver<Option<PhaseTask>>&OptionResolver<PhaseTask>
     */
    protected static function makeOption(Closure $read): PhaseTaskResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends PhaseTaskResolver<Option<PhaseTask>>
             *
             * @implements OptionResolver<PhaseTask>
             */
            class extends PhaseTaskResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseTask>): Collection<int, PhaseTask>  $read
     * @return PhaseTaskResolver<Collection<int, PhaseTask>>&CollectionResolver<PhaseTask>
     */
    protected static function makeCollection(Closure $read): PhaseTaskResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends PhaseTaskResolver<Collection<int, PhaseTask>>
             *
             * @implements CollectionResolver<PhaseTask>
             */
            class extends PhaseTaskResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PhaseTask>): LengthAwarePaginator<int, PhaseTask>  $read
     * @return PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>>&PaginatorResolver<PhaseTask>
     */
    protected static function makePaginator(Closure $read): PhaseTaskResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>>
             *
             * @implements PaginatorResolver<PhaseTask>
             */
            class extends PhaseTaskResolver implements PaginatorResolver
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
        $query = $this->readQuery(PhaseTask::query());

        return $this->readFrom($query);
    }
}
