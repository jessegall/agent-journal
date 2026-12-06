<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Generated;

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
use Domain\Documents\Models\RecordSettlement;
use Domain\Documents\Resolvers\RecordSettlementResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of RecordSettlementResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<RecordSettlement>
 *
 * @phpstan-type RecordSettlementRecordResult RecordSettlementResolver<RecordSettlement>&RecordResolver<RecordSettlement>
 * @phpstan-type RecordSettlementOptionResult RecordSettlementResolver<Option<RecordSettlement>>&OptionResolver<RecordSettlement>
 * @phpstan-type RecordSettlementCollectionResult RecordSettlementResolver<Collection<int, RecordSettlement>>&CollectionResolver<RecordSettlement>
 * @phpstan-type RecordSettlementPaginatorResult RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>>&PaginatorResolver<RecordSettlement>
 */
trait RecordSettlementResolverMakers
{
    /**
     * @use ResolvesRecords<RecordSettlement, RecordSettlementRecordResult, RecordSettlementOptionResult, RecordSettlementCollectionResult, RecordSettlementPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement>
     */
    protected static function scopeOneById(string $id): RecordSettlementResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>
     */
    protected static function scopeOptionalById(string $id): RecordSettlementResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>
     */
    protected static function scopeManyById(string ...$ids): RecordSettlementResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RecordSettlementResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement>
     */
    public static function oneInScope(callable|RecordScope $scope): RecordSettlementResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>
     */
    public static function optionalInScope(callable|RecordScope $scope): RecordSettlementResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>
     */
    public static function manyInScope(callable|RecordScope $scope): RecordSettlementResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RecordSettlementResolver&PaginatorResolver {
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
     * A resolver of RecordSettlement records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<RecordSettlement>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<RecordSettlement>
     */
    public static function modelClass(): string
    {
        return RecordSettlement::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(RecordSettlement::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(RecordSettlement::class);
    }

    /**
     * @param  Closure(JournalBuilder<RecordSettlement>): RecordSettlement  $read
     * @return RecordSettlementResolver<RecordSettlement>&RecordResolver<RecordSettlement>
     */
    protected static function makeRecord(Closure $read): RecordSettlementResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends RecordSettlementResolver<RecordSettlement>
             *
             * @implements RecordResolver<RecordSettlement>
             */
            class extends RecordSettlementResolver implements RecordResolver
            {
                final public function resolve(): RecordSettlement
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RecordSettlement>): Option<RecordSettlement>  $read
     * @return RecordSettlementResolver<Option<RecordSettlement>>&OptionResolver<RecordSettlement>
     */
    protected static function makeOption(Closure $read): RecordSettlementResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends RecordSettlementResolver<Option<RecordSettlement>>
             *
             * @implements OptionResolver<RecordSettlement>
             */
            class extends RecordSettlementResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RecordSettlement>): Collection<int, RecordSettlement>  $read
     * @return RecordSettlementResolver<Collection<int, RecordSettlement>>&CollectionResolver<RecordSettlement>
     */
    protected static function makeCollection(Closure $read): RecordSettlementResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends RecordSettlementResolver<Collection<int, RecordSettlement>>
             *
             * @implements CollectionResolver<RecordSettlement>
             */
            class extends RecordSettlementResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<RecordSettlement>): LengthAwarePaginator<int, RecordSettlement>  $read
     * @return RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>>&PaginatorResolver<RecordSettlement>
     */
    protected static function makePaginator(Closure $read): RecordSettlementResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>>
             *
             * @implements PaginatorResolver<RecordSettlement>
             */
            class extends RecordSettlementResolver implements PaginatorResolver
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
        $query = $this->readQuery(RecordSettlement::query());

        return $this->readFrom($query);
    }
}
