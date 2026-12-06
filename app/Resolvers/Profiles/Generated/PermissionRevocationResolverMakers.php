<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\PermissionRevocation;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\PermissionRevocationResolver;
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
 * The standard makers of PermissionRevocationResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<PermissionRevocation>
 *
 * @phpstan-type PermissionRevocationRecordResult PermissionRevocationResolver<PermissionRevocation>&RecordResolver<PermissionRevocation>
 * @phpstan-type PermissionRevocationOptionResult PermissionRevocationResolver<Option<PermissionRevocation>>&OptionResolver<PermissionRevocation>
 * @phpstan-type PermissionRevocationCollectionResult PermissionRevocationResolver<Collection<int, PermissionRevocation>>&CollectionResolver<PermissionRevocation>
 * @phpstan-type PermissionRevocationPaginatorResult PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>>&PaginatorResolver<PermissionRevocation>
 */
trait PermissionRevocationResolverMakers
{
    /**
     * @use ResolvesRecords<PermissionRevocation, PermissionRevocationRecordResult, PermissionRevocationOptionResult, PermissionRevocationCollectionResult, PermissionRevocationPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return PermissionRevocationResolver<PermissionRevocation> & RecordResolver<PermissionRevocation>
     */
    protected static function scopeOneById(string $id): PermissionRevocationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PermissionRevocationResolver<Option<PermissionRevocation>> & OptionResolver<PermissionRevocation>
     */
    protected static function scopeOptionalById(string $id): PermissionRevocationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return PermissionRevocationResolver<Collection<int, PermissionRevocation>> & CollectionResolver<PermissionRevocation>
     */
    protected static function scopeManyById(string ...$ids): PermissionRevocationResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>> & PaginatorResolver<PermissionRevocation>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): PermissionRevocationResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<PermissionRevocation>): mixed) | RecordScope<PermissionRevocation>  $scope
     * @return PermissionRevocationResolver<PermissionRevocation> & RecordResolver<PermissionRevocation>
     */
    public static function oneInScope(callable|RecordScope $scope): PermissionRevocationResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PermissionRevocation>): mixed) | RecordScope<PermissionRevocation>  $scope
     * @return PermissionRevocationResolver<Option<PermissionRevocation>> & OptionResolver<PermissionRevocation>
     */
    public static function optionalInScope(callable|RecordScope $scope): PermissionRevocationResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PermissionRevocation>): mixed) | RecordScope<PermissionRevocation>  $scope
     * @return PermissionRevocationResolver<Collection<int, PermissionRevocation>> & CollectionResolver<PermissionRevocation>
     */
    public static function manyInScope(callable|RecordScope $scope): PermissionRevocationResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<PermissionRevocation>): mixed) | RecordScope<PermissionRevocation>  $scope
     * @return PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>> & PaginatorResolver<PermissionRevocation>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): PermissionRevocationResolver&PaginatorResolver {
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
     * A resolver of PermissionRevocation records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<PermissionRevocation>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<PermissionRevocation>
     */
    public static function modelClass(): string
    {
        return PermissionRevocation::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(PermissionRevocation::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(PermissionRevocation::class);
    }

    /**
     * @param  Closure(JournalBuilder<PermissionRevocation>): PermissionRevocation  $read
     * @return PermissionRevocationResolver<PermissionRevocation>&RecordResolver<PermissionRevocation>
     */
    protected static function makeRecord(Closure $read): PermissionRevocationResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends PermissionRevocationResolver<PermissionRevocation>
             *
             * @implements RecordResolver<PermissionRevocation>
             */
            class extends PermissionRevocationResolver implements RecordResolver
            {
                final public function resolve(): PermissionRevocation
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PermissionRevocation>): Option<PermissionRevocation>  $read
     * @return PermissionRevocationResolver<Option<PermissionRevocation>>&OptionResolver<PermissionRevocation>
     */
    protected static function makeOption(Closure $read): PermissionRevocationResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends PermissionRevocationResolver<Option<PermissionRevocation>>
             *
             * @implements OptionResolver<PermissionRevocation>
             */
            class extends PermissionRevocationResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PermissionRevocation>): Collection<int, PermissionRevocation>  $read
     * @return PermissionRevocationResolver<Collection<int, PermissionRevocation>>&CollectionResolver<PermissionRevocation>
     */
    protected static function makeCollection(Closure $read): PermissionRevocationResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends PermissionRevocationResolver<Collection<int, PermissionRevocation>>
             *
             * @implements CollectionResolver<PermissionRevocation>
             */
            class extends PermissionRevocationResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<PermissionRevocation>): LengthAwarePaginator<int, PermissionRevocation>  $read
     * @return PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>>&PaginatorResolver<PermissionRevocation>
     */
    protected static function makePaginator(Closure $read): PermissionRevocationResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>>
             *
             * @implements PaginatorResolver<PermissionRevocation>
             */
            class extends PermissionRevocationResolver implements PaginatorResolver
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
        $query = $this->readQuery(PermissionRevocation::query());

        return $this->readFrom($query);
    }
}
