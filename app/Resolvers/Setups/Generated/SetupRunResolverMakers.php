<?php

declare(strict_types=1);

namespace App\Resolvers\Setups\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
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
 * The standard makers of SetupRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SetupRun>
 *
 * @phpstan-type SetupRunRecordResult SetupRunResolver<SetupRun>&RecordResolver<SetupRun>
 * @phpstan-type SetupRunOptionResult SetupRunResolver<Option<SetupRun>>&OptionResolver<SetupRun>
 * @phpstan-type SetupRunCollectionResult SetupRunResolver<Collection<int, SetupRun>>&CollectionResolver<SetupRun>
 * @phpstan-type SetupRunPaginatorResult SetupRunResolver<LengthAwarePaginator<int, SetupRun>>&PaginatorResolver<SetupRun>
 */
trait SetupRunResolverMakers
{
    /**
     * @use ResolvesRecords<SetupRun, SetupRunRecordResult, SetupRunOptionResult, SetupRunCollectionResult, SetupRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SetupRunResolver<SetupRun> & RecordResolver<SetupRun>
     */
    protected static function scopeOneById(string $id): SetupRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SetupRunResolver<Option<SetupRun>> & OptionResolver<SetupRun>
     */
    protected static function scopeOptionalById(string $id): SetupRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SetupRunResolver<Collection<int, SetupRun>> & CollectionResolver<SetupRun>
     */
    protected static function scopeManyById(string ...$ids): SetupRunResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SetupRunResolver<LengthAwarePaginator<int, SetupRun>> & PaginatorResolver<SetupRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SetupRunResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SetupRun>): mixed) | RecordScope<SetupRun>  $scope
     * @return SetupRunResolver<SetupRun> & RecordResolver<SetupRun>
     */
    public static function oneInScope(callable|RecordScope $scope): SetupRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SetupRun>): mixed) | RecordScope<SetupRun>  $scope
     * @return SetupRunResolver<Option<SetupRun>> & OptionResolver<SetupRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): SetupRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SetupRun>): mixed) | RecordScope<SetupRun>  $scope
     * @return SetupRunResolver<Collection<int, SetupRun>> & CollectionResolver<SetupRun>
     */
    public static function manyInScope(callable|RecordScope $scope): SetupRunResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SetupRun>): mixed) | RecordScope<SetupRun>  $scope
     * @return SetupRunResolver<LengthAwarePaginator<int, SetupRun>> & PaginatorResolver<SetupRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SetupRunResolver&PaginatorResolver {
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
     * A resolver of SetupRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SetupRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SetupRun>
     */
    public static function modelClass(): string
    {
        return SetupRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SetupRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SetupRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<SetupRun>): SetupRun  $read
     * @return SetupRunResolver<SetupRun>&RecordResolver<SetupRun>
     */
    protected static function makeRecord(Closure $read): SetupRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SetupRunResolver<SetupRun>
             *
             * @implements RecordResolver<SetupRun>
             */
            class extends SetupRunResolver implements RecordResolver
            {
                final public function resolve(): SetupRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SetupRun>): Option<SetupRun>  $read
     * @return SetupRunResolver<Option<SetupRun>>&OptionResolver<SetupRun>
     */
    protected static function makeOption(Closure $read): SetupRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SetupRunResolver<Option<SetupRun>>
             *
             * @implements OptionResolver<SetupRun>
             */
            class extends SetupRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SetupRun>): Collection<int, SetupRun>  $read
     * @return SetupRunResolver<Collection<int, SetupRun>>&CollectionResolver<SetupRun>
     */
    protected static function makeCollection(Closure $read): SetupRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SetupRunResolver<Collection<int, SetupRun>>
             *
             * @implements CollectionResolver<SetupRun>
             */
            class extends SetupRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SetupRun>): LengthAwarePaginator<int, SetupRun>  $read
     * @return SetupRunResolver<LengthAwarePaginator<int, SetupRun>>&PaginatorResolver<SetupRun>
     */
    protected static function makePaginator(Closure $read): SetupRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SetupRunResolver<LengthAwarePaginator<int, SetupRun>>
             *
             * @implements PaginatorResolver<SetupRun>
             */
            class extends SetupRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(SetupRun::query());

        return $this->readFrom($query);
    }
}
