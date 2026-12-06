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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>
     */
    protected static function scopeOptionalById(string $id): RecordSettlementResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>
     */
    protected static function scopeManyById(string ...$ids): RecordSettlementResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): RecordSettlementResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement>
     */
    public static function oneInScope(callable|RecordScope $scope): RecordSettlementResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>
     */
    public static function optionalInScope(callable|RecordScope $scope): RecordSettlementResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>
     */
    public static function manyInScope(callable|RecordScope $scope): RecordSettlementResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<RecordSettlement>): mixed) | RecordScope<RecordSettlement>  $scope
     * @return RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): RecordSettlementResolver&PaginatorResolver {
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
     * The read is given the RecordSettlement records the caller may read.
     *
     * @param  Closure(JournalBuilder<RecordSettlement>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends RecordSettlementResolver<RecordSettlement>
             *
             * @implements RecordResolver<RecordSettlement>
             */
            class($read) extends RecordSettlementResolver implements RecordResolver
            {
                final public function resolve(): RecordSettlement
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<RecordSettlement>): Option<RecordSettlement>  $read
     * @return RecordSettlementResolver<Option<RecordSettlement>>&OptionResolver<RecordSettlement>
     */
    protected static function makeOption(Closure $read): RecordSettlementResolver&OptionResolver
    {
        return new
            /**
             * @extends RecordSettlementResolver<Option<RecordSettlement>>
             *
             * @implements OptionResolver<RecordSettlement>
             */
            class($read) extends RecordSettlementResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<RecordSettlement>): Collection<int, RecordSettlement>  $read
     * @return RecordSettlementResolver<Collection<int, RecordSettlement>>&CollectionResolver<RecordSettlement>
     */
    protected static function makeCollection(Closure $read): RecordSettlementResolver&CollectionResolver
    {
        return new
            /**
             * @extends RecordSettlementResolver<Collection<int, RecordSettlement>>
             *
             * @implements CollectionResolver<RecordSettlement>
             */
            class($read) extends RecordSettlementResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<RecordSettlement>): LengthAwarePaginator<int, RecordSettlement>  $read
     * @return RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>>&PaginatorResolver<RecordSettlement>
     */
    protected static function makePaginator(Closure $read): RecordSettlementResolver&PaginatorResolver
    {
        return new
            /**
             * @extends RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>>
             *
             * @implements PaginatorResolver<RecordSettlement>
             */
            class($read) extends RecordSettlementResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };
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
        $query = $this->queryAsAsked(RecordSettlement::query());

        return ($this->read)($query);
    }
}
