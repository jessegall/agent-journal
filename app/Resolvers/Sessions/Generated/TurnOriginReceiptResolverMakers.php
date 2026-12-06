<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\TurnOriginReceiptResolver;
use App\Sessions\Models\TurnOriginReceipt;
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
 * The standard makers of TurnOriginReceiptResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<TurnOriginReceipt>
 *
 * @phpstan-type TurnOriginReceiptRecordResult TurnOriginReceiptResolver<TurnOriginReceipt>&RecordResolver<TurnOriginReceipt>
 * @phpstan-type TurnOriginReceiptOptionResult TurnOriginReceiptResolver<Option<TurnOriginReceipt>>&OptionResolver<TurnOriginReceipt>
 * @phpstan-type TurnOriginReceiptCollectionResult TurnOriginReceiptResolver<Collection<int, TurnOriginReceipt>>&CollectionResolver<TurnOriginReceipt>
 * @phpstan-type TurnOriginReceiptPaginatorResult TurnOriginReceiptResolver<LengthAwarePaginator<int, TurnOriginReceipt>>&PaginatorResolver<TurnOriginReceipt>
 */
trait TurnOriginReceiptResolverMakers
{
    /**
     * @use ResolvesRecords<TurnOriginReceipt, TurnOriginReceiptRecordResult, TurnOriginReceiptOptionResult, TurnOriginReceiptCollectionResult, TurnOriginReceiptPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return TurnOriginReceiptResolver<TurnOriginReceipt> & RecordResolver<TurnOriginReceipt>
     */
    protected static function scopeOneById(string $id): TurnOriginReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TurnOriginReceiptResolver<Option<TurnOriginReceipt>> & OptionResolver<TurnOriginReceipt>
     */
    protected static function scopeOptionalById(string $id): TurnOriginReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return TurnOriginReceiptResolver<Collection<int, TurnOriginReceipt>> & CollectionResolver<TurnOriginReceipt>
     */
    protected static function scopeManyById(string ...$ids): TurnOriginReceiptResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return TurnOriginReceiptResolver<LengthAwarePaginator<int, TurnOriginReceipt>> & PaginatorResolver<TurnOriginReceipt>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): TurnOriginReceiptResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<TurnOriginReceipt>): mixed) | RecordScope<TurnOriginReceipt>  $scope
     * @return TurnOriginReceiptResolver<TurnOriginReceipt> & RecordResolver<TurnOriginReceipt>
     */
    public static function oneInScope(callable|RecordScope $scope): TurnOriginReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TurnOriginReceipt>): mixed) | RecordScope<TurnOriginReceipt>  $scope
     * @return TurnOriginReceiptResolver<Option<TurnOriginReceipt>> & OptionResolver<TurnOriginReceipt>
     */
    public static function optionalInScope(callable|RecordScope $scope): TurnOriginReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TurnOriginReceipt>): mixed) | RecordScope<TurnOriginReceipt>  $scope
     * @return TurnOriginReceiptResolver<Collection<int, TurnOriginReceipt>> & CollectionResolver<TurnOriginReceipt>
     */
    public static function manyInScope(callable|RecordScope $scope): TurnOriginReceiptResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<TurnOriginReceipt>): mixed) | RecordScope<TurnOriginReceipt>  $scope
     * @return TurnOriginReceiptResolver<LengthAwarePaginator<int, TurnOriginReceipt>> & PaginatorResolver<TurnOriginReceipt>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): TurnOriginReceiptResolver&PaginatorResolver {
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
     * A resolver of TurnOriginReceipt records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<TurnOriginReceipt>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<TurnOriginReceipt>
     */
    public static function modelClass(): string
    {
        return TurnOriginReceipt::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(TurnOriginReceipt::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(TurnOriginReceipt::class);
    }

    /**
     * @param  Closure(JournalBuilder<TurnOriginReceipt>): TurnOriginReceipt  $read
     * @return TurnOriginReceiptResolver<TurnOriginReceipt>&RecordResolver<TurnOriginReceipt>
     */
    protected static function makeRecord(Closure $read): TurnOriginReceiptResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends TurnOriginReceiptResolver<TurnOriginReceipt>
             *
             * @implements RecordResolver<TurnOriginReceipt>
             */
            class extends TurnOriginReceiptResolver implements RecordResolver
            {
                final public function resolve(): TurnOriginReceipt
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TurnOriginReceipt>): Option<TurnOriginReceipt>  $read
     * @return TurnOriginReceiptResolver<Option<TurnOriginReceipt>>&OptionResolver<TurnOriginReceipt>
     */
    protected static function makeOption(Closure $read): TurnOriginReceiptResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends TurnOriginReceiptResolver<Option<TurnOriginReceipt>>
             *
             * @implements OptionResolver<TurnOriginReceipt>
             */
            class extends TurnOriginReceiptResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TurnOriginReceipt>): Collection<int, TurnOriginReceipt>  $read
     * @return TurnOriginReceiptResolver<Collection<int, TurnOriginReceipt>>&CollectionResolver<TurnOriginReceipt>
     */
    protected static function makeCollection(Closure $read): TurnOriginReceiptResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends TurnOriginReceiptResolver<Collection<int, TurnOriginReceipt>>
             *
             * @implements CollectionResolver<TurnOriginReceipt>
             */
            class extends TurnOriginReceiptResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<TurnOriginReceipt>): LengthAwarePaginator<int, TurnOriginReceipt>  $read
     * @return TurnOriginReceiptResolver<LengthAwarePaginator<int, TurnOriginReceipt>>&PaginatorResolver<TurnOriginReceipt>
     */
    protected static function makePaginator(Closure $read): TurnOriginReceiptResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends TurnOriginReceiptResolver<LengthAwarePaginator<int, TurnOriginReceipt>>
             *
             * @implements PaginatorResolver<TurnOriginReceipt>
             */
            class extends TurnOriginReceiptResolver implements PaginatorResolver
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
        $query = $this->readQuery(TurnOriginReceipt::query());

        return $this->readFrom($query);
    }
}
