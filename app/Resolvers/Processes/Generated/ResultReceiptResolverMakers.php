<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\ResultReceipt;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\ResultReceiptResolver;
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
 * The standard makers of ResultReceiptResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ResultReceipt>
 *
 * @phpstan-type ResultReceiptRecordResult ResultReceiptResolver<ResultReceipt>&RecordResolver<ResultReceipt>
 * @phpstan-type ResultReceiptOptionResult ResultReceiptResolver<Option<ResultReceipt>>&OptionResolver<ResultReceipt>
 * @phpstan-type ResultReceiptCollectionResult ResultReceiptResolver<Collection<int, ResultReceipt>>&CollectionResolver<ResultReceipt>
 * @phpstan-type ResultReceiptPaginatorResult ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>>&PaginatorResolver<ResultReceipt>
 */
trait ResultReceiptResolverMakers
{
    /**
     * @use ResolvesRecords<ResultReceipt, ResultReceiptRecordResult, ResultReceiptOptionResult, ResultReceiptCollectionResult, ResultReceiptPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>
     */
    protected static function scopeOneById(string $id): ResultReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>
     */
    protected static function scopeOptionalById(string $id): ResultReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>
     */
    protected static function scopeManyById(string ...$ids): ResultReceiptResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ResultReceiptResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ResultReceipt>): mixed) | RecordScope<ResultReceipt>  $scope
     * @return ResultReceiptResolver<ResultReceipt> & RecordResolver<ResultReceipt>
     */
    public static function oneInScope(callable|RecordScope $scope): ResultReceiptResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ResultReceipt>): mixed) | RecordScope<ResultReceipt>  $scope
     * @return ResultReceiptResolver<Option<ResultReceipt>> & OptionResolver<ResultReceipt>
     */
    public static function optionalInScope(callable|RecordScope $scope): ResultReceiptResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ResultReceipt>): mixed) | RecordScope<ResultReceipt>  $scope
     * @return ResultReceiptResolver<Collection<int, ResultReceipt>> & CollectionResolver<ResultReceipt>
     */
    public static function manyInScope(callable|RecordScope $scope): ResultReceiptResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ResultReceipt>): mixed) | RecordScope<ResultReceipt>  $scope
     * @return ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>> & PaginatorResolver<ResultReceipt>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ResultReceiptResolver&PaginatorResolver {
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
     * A resolver of ResultReceipt records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ResultReceipt>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ResultReceipt>
     */
    public static function modelClass(): string
    {
        return ResultReceipt::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ResultReceipt::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ResultReceipt::class);
    }

    /**
     * @param  Closure(JournalBuilder<ResultReceipt>): ResultReceipt  $read
     * @return ResultReceiptResolver<ResultReceipt>&RecordResolver<ResultReceipt>
     */
    protected static function makeRecord(Closure $read): ResultReceiptResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ResultReceiptResolver<ResultReceipt>
             *
             * @implements RecordResolver<ResultReceipt>
             */
            class extends ResultReceiptResolver implements RecordResolver
            {
                final public function resolve(): ResultReceipt
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ResultReceipt>): Option<ResultReceipt>  $read
     * @return ResultReceiptResolver<Option<ResultReceipt>>&OptionResolver<ResultReceipt>
     */
    protected static function makeOption(Closure $read): ResultReceiptResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ResultReceiptResolver<Option<ResultReceipt>>
             *
             * @implements OptionResolver<ResultReceipt>
             */
            class extends ResultReceiptResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ResultReceipt>): Collection<int, ResultReceipt>  $read
     * @return ResultReceiptResolver<Collection<int, ResultReceipt>>&CollectionResolver<ResultReceipt>
     */
    protected static function makeCollection(Closure $read): ResultReceiptResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ResultReceiptResolver<Collection<int, ResultReceipt>>
             *
             * @implements CollectionResolver<ResultReceipt>
             */
            class extends ResultReceiptResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ResultReceipt>): LengthAwarePaginator<int, ResultReceipt>  $read
     * @return ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>>&PaginatorResolver<ResultReceipt>
     */
    protected static function makePaginator(Closure $read): ResultReceiptResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ResultReceiptResolver<LengthAwarePaginator<int, ResultReceipt>>
             *
             * @implements PaginatorResolver<ResultReceipt>
             */
            class extends ResultReceiptResolver implements PaginatorResolver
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
        $query = $this->readQuery(ResultReceipt::query());

        return $this->readFrom($query);
    }
}
