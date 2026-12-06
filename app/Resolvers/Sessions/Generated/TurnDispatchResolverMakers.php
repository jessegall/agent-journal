<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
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
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of TurnDispatchResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TurnDispatch>
 *
 * @phpstan-type TurnDispatchRecordResult TurnDispatchResolver<TurnDispatch>&RecordResolver<TurnDispatch>
 * @phpstan-type TurnDispatchOptionResult TurnDispatchResolver<Option<TurnDispatch>>&OptionResolver<TurnDispatch>
 * @phpstan-type TurnDispatchCollectionResult TurnDispatchResolver<Collection<int, TurnDispatch>>&CollectionResolver<TurnDispatch>
 * @phpstan-type TurnDispatchPaginatorResult TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>>&PaginatorResolver<TurnDispatch>
 */
trait TurnDispatchResolverMakers
{
    /**
     * @use ResolvesRecords<TurnDispatch, TurnDispatchRecordResult, TurnDispatchOptionResult, TurnDispatchCollectionResult, TurnDispatchPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>
     */
    protected static function scopeOneById(string $id): TurnDispatchResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>
     */
    protected static function scopeOptionalById(string $id): TurnDispatchResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>
     */
    protected static function scopeManyById(string ...$ids): TurnDispatchResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TurnDispatchResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TurnDispatch>): mixed) | RecordScope<TurnDispatch>  $scope
     * @return TurnDispatchResolver<TurnDispatch> & RecordResolver<TurnDispatch>
     */
    public static function oneInScope(callable|RecordScope $scope): TurnDispatchResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TurnDispatch>): mixed) | RecordScope<TurnDispatch>  $scope
     * @return TurnDispatchResolver<Option<TurnDispatch>> & OptionResolver<TurnDispatch>
     */
    public static function optionalInScope(callable|RecordScope $scope): TurnDispatchResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TurnDispatch>): mixed) | RecordScope<TurnDispatch>  $scope
     * @return TurnDispatchResolver<Collection<int, TurnDispatch>> & CollectionResolver<TurnDispatch>
     */
    public static function manyInScope(callable|RecordScope $scope): TurnDispatchResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TurnDispatch>): mixed) | RecordScope<TurnDispatch>  $scope
     * @return TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>> & PaginatorResolver<TurnDispatch>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TurnDispatchResolver&PaginatorResolver {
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
     * A resolver of TurnDispatch records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TurnDispatch>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TurnDispatch>
     */
    public static function modelClass(): string
    {
        return TurnDispatch::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TurnDispatch::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TurnDispatch::class);
    }

    /**
     * @param  Closure(JournalBuilder<TurnDispatch>): TurnDispatch  $read
     * @return TurnDispatchResolver<TurnDispatch>&RecordResolver<TurnDispatch>
     */
    protected static function makeRecord(Closure $read): TurnDispatchResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TurnDispatchResolver<TurnDispatch>
             *
             * @implements RecordResolver<TurnDispatch>
             */
            class extends TurnDispatchResolver implements RecordResolver
            {
                final public function resolve(): TurnDispatch
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TurnDispatch>): Option<TurnDispatch>  $read
     * @return TurnDispatchResolver<Option<TurnDispatch>>&OptionResolver<TurnDispatch>
     */
    protected static function makeOption(Closure $read): TurnDispatchResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TurnDispatchResolver<Option<TurnDispatch>>
             *
             * @implements OptionResolver<TurnDispatch>
             */
            class extends TurnDispatchResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TurnDispatch>): Collection<int, TurnDispatch>  $read
     * @return TurnDispatchResolver<Collection<int, TurnDispatch>>&CollectionResolver<TurnDispatch>
     */
    protected static function makeCollection(Closure $read): TurnDispatchResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TurnDispatchResolver<Collection<int, TurnDispatch>>
             *
             * @implements CollectionResolver<TurnDispatch>
             */
            class extends TurnDispatchResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TurnDispatch>): LengthAwarePaginator<int, TurnDispatch>  $read
     * @return TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>>&PaginatorResolver<TurnDispatch>
     */
    protected static function makePaginator(Closure $read): TurnDispatchResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TurnDispatchResolver<LengthAwarePaginator<int, TurnDispatch>>
             *
             * @implements PaginatorResolver<TurnDispatch>
             */
            class extends TurnDispatchResolver implements PaginatorResolver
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
        $query = $this->readQuery(TurnDispatch::query());

        return $this->readFrom($query);
    }
}
