<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\PendingFactDeliveryResolver;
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
 * The standard makers of PendingFactDeliveryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<PendingFactDelivery>
 *
 * @phpstan-type PendingFactDeliveryRecordResult PendingFactDeliveryResolver<PendingFactDelivery>&RecordResolver<PendingFactDelivery>
 * @phpstan-type PendingFactDeliveryOptionResult PendingFactDeliveryResolver<Option<PendingFactDelivery>>&OptionResolver<PendingFactDelivery>
 * @phpstan-type PendingFactDeliveryCollectionResult PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>&CollectionResolver<PendingFactDelivery>
 * @phpstan-type PendingFactDeliveryPaginatorResult PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>>&PaginatorResolver<PendingFactDelivery>
 */
trait PendingFactDeliveryResolverMakers
{
    /**
     * @use ResolvesRecords<PendingFactDelivery, PendingFactDeliveryRecordResult, PendingFactDeliveryOptionResult, PendingFactDeliveryCollectionResult, PendingFactDeliveryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PendingFactDeliveryResolver<PendingFactDelivery> & RecordResolver<PendingFactDelivery>
     */
    protected static function scopeOneById(string $id): PendingFactDeliveryResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>> & OptionResolver<PendingFactDelivery>
     */
    protected static function scopeOptionalById(string $id): PendingFactDeliveryResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>> & CollectionResolver<PendingFactDelivery>
     */
    protected static function scopeManyById(string ...$ids): PendingFactDeliveryResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>> & PaginatorResolver<PendingFactDelivery>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PendingFactDeliveryResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<PendingFactDelivery> & RecordResolver<PendingFactDelivery>
     */
    public static function oneInScope(callable|RecordScope $scope): PendingFactDeliveryResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>> & OptionResolver<PendingFactDelivery>
     */
    public static function optionalInScope(callable|RecordScope $scope): PendingFactDeliveryResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>> & CollectionResolver<PendingFactDelivery>
     */
    public static function manyInScope(callable|RecordScope $scope): PendingFactDeliveryResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>> & PaginatorResolver<PendingFactDelivery>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PendingFactDeliveryResolver&PaginatorResolver {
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
     * The read is given the PendingFactDelivery records the caller may read.
     *
     * @param  Closure(JournalBuilder<PendingFactDelivery>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<PendingFactDelivery>
     */
    public static function modelClass(): string
    {
        return PendingFactDelivery::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(PendingFactDelivery::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(PendingFactDelivery::class);
    }

    /**
     * @param  Closure(JournalBuilder<PendingFactDelivery>): PendingFactDelivery  $read
     * @return PendingFactDeliveryResolver<PendingFactDelivery>&RecordResolver<PendingFactDelivery>
     */
    protected static function makeRecord(Closure $read): PendingFactDeliveryResolver&RecordResolver
    {
        return new
            /**
             * @extends PendingFactDeliveryResolver<PendingFactDelivery>
             *
             * @implements RecordResolver<PendingFactDelivery>
             */
            class($read) extends PendingFactDeliveryResolver implements RecordResolver
            {
                final public function resolve(): PendingFactDelivery
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<PendingFactDelivery>): Option<PendingFactDelivery>  $read
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>>&OptionResolver<PendingFactDelivery>
     */
    protected static function makeOption(Closure $read): PendingFactDeliveryResolver&OptionResolver
    {
        return new
            /**
             * @extends PendingFactDeliveryResolver<Option<PendingFactDelivery>>
             *
             * @implements OptionResolver<PendingFactDelivery>
             */
            class($read) extends PendingFactDeliveryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<PendingFactDelivery>): Collection<int, PendingFactDelivery>  $read
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>&CollectionResolver<PendingFactDelivery>
     */
    protected static function makeCollection(Closure $read): PendingFactDeliveryResolver&CollectionResolver
    {
        return new
            /**
             * @extends PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>
             *
             * @implements CollectionResolver<PendingFactDelivery>
             */
            class($read) extends PendingFactDeliveryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<PendingFactDelivery>): LengthAwarePaginator<int, PendingFactDelivery>  $read
     * @return PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>>&PaginatorResolver<PendingFactDelivery>
     */
    protected static function makePaginator(Closure $read): PendingFactDeliveryResolver&PaginatorResolver
    {
        return new
            /**
             * @extends PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>>
             *
             * @implements PaginatorResolver<PendingFactDelivery>
             */
            class($read) extends PendingFactDeliveryResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(PendingFactDelivery::query());

        return ($this->read)($query);
    }
}
