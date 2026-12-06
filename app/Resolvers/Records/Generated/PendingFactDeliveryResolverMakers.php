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
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>> & OptionResolver<PendingFactDelivery>
     */
    protected static function scopeOptionalById(string $id): PendingFactDeliveryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>> & CollectionResolver<PendingFactDelivery>
     */
    protected static function scopeManyById(string ...$ids): PendingFactDeliveryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>> & PaginatorResolver<PendingFactDelivery>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PendingFactDeliveryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<PendingFactDelivery> & RecordResolver<PendingFactDelivery>
     */
    public static function oneInScope(callable|RecordScope $scope): PendingFactDeliveryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>> & OptionResolver<PendingFactDelivery>
     */
    public static function optionalInScope(callable|RecordScope $scope): PendingFactDeliveryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>> & CollectionResolver<PendingFactDelivery>
     */
    public static function manyInScope(callable|RecordScope $scope): PendingFactDeliveryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PendingFactDelivery>): mixed) | RecordScope<PendingFactDelivery>  $scope
     * @return PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>> & PaginatorResolver<PendingFactDelivery>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PendingFactDeliveryResolver&PaginatorResolver {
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
     * A resolver of PendingFactDelivery records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<PendingFactDelivery>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends PendingFactDeliveryResolver<PendingFactDelivery>
             *
             * @implements RecordResolver<PendingFactDelivery>
             */
            class extends PendingFactDeliveryResolver implements RecordResolver
            {
                final public function resolve(): PendingFactDelivery
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PendingFactDelivery>): Option<PendingFactDelivery>  $read
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>>&OptionResolver<PendingFactDelivery>
     */
    protected static function makeOption(Closure $read): PendingFactDeliveryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends PendingFactDeliveryResolver<Option<PendingFactDelivery>>
             *
             * @implements OptionResolver<PendingFactDelivery>
             */
            class extends PendingFactDeliveryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PendingFactDelivery>): Collection<int, PendingFactDelivery>  $read
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>&CollectionResolver<PendingFactDelivery>
     */
    protected static function makeCollection(Closure $read): PendingFactDeliveryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>
             *
             * @implements CollectionResolver<PendingFactDelivery>
             */
            class extends PendingFactDeliveryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PendingFactDelivery>): LengthAwarePaginator<int, PendingFactDelivery>  $read
     * @return PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>>&PaginatorResolver<PendingFactDelivery>
     */
    protected static function makePaginator(Closure $read): PendingFactDeliveryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>>
             *
             * @implements PaginatorResolver<PendingFactDelivery>
             */
            class extends PendingFactDeliveryResolver implements PaginatorResolver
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
        $query = $this->readQuery(PendingFactDelivery::query());

        return $this->readFrom($query);
    }
}
