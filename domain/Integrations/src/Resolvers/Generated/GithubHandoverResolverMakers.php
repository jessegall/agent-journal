<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers\Generated;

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
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of GithubHandoverResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<GithubHandover>
 *
 * @phpstan-type GithubHandoverRecordResult GithubHandoverResolver<GithubHandover>&RecordResolver<GithubHandover>
 * @phpstan-type GithubHandoverOptionResult GithubHandoverResolver<Option<GithubHandover>>&OptionResolver<GithubHandover>
 * @phpstan-type GithubHandoverCollectionResult GithubHandoverResolver<Collection<int, GithubHandover>>&CollectionResolver<GithubHandover>
 * @phpstan-type GithubHandoverPaginatorResult GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>>&PaginatorResolver<GithubHandover>
 */
trait GithubHandoverResolverMakers
{
    /**
     * @use ResolvesRecords<GithubHandover, GithubHandoverRecordResult, GithubHandoverOptionResult, GithubHandoverCollectionResult, GithubHandoverPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover>
     */
    protected static function scopeOneById(string $id): GithubHandoverResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>
     */
    protected static function scopeOptionalById(string $id): GithubHandoverResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>
     */
    protected static function scopeManyById(string ...$ids): GithubHandoverResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): GithubHandoverResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover>
     */
    public static function oneInScope(callable|RecordScope $scope): GithubHandoverResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>
     */
    public static function optionalInScope(callable|RecordScope $scope): GithubHandoverResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>
     */
    public static function manyInScope(callable|RecordScope $scope): GithubHandoverResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): GithubHandoverResolver&PaginatorResolver {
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
     * A resolver of GithubHandover records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<GithubHandover>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<GithubHandover>
     */
    public static function modelClass(): string
    {
        return GithubHandover::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(GithubHandover::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(GithubHandover::class);
    }

    /**
     * @param  Closure(JournalBuilder<GithubHandover>): GithubHandover  $read
     * @return GithubHandoverResolver<GithubHandover>&RecordResolver<GithubHandover>
     */
    protected static function makeRecord(Closure $read): GithubHandoverResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends GithubHandoverResolver<GithubHandover>
             *
             * @implements RecordResolver<GithubHandover>
             */
            class extends GithubHandoverResolver implements RecordResolver
            {
                final public function resolve(): GithubHandover
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<GithubHandover>): Option<GithubHandover>  $read
     * @return GithubHandoverResolver<Option<GithubHandover>>&OptionResolver<GithubHandover>
     */
    protected static function makeOption(Closure $read): GithubHandoverResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends GithubHandoverResolver<Option<GithubHandover>>
             *
             * @implements OptionResolver<GithubHandover>
             */
            class extends GithubHandoverResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<GithubHandover>): Collection<int, GithubHandover>  $read
     * @return GithubHandoverResolver<Collection<int, GithubHandover>>&CollectionResolver<GithubHandover>
     */
    protected static function makeCollection(Closure $read): GithubHandoverResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends GithubHandoverResolver<Collection<int, GithubHandover>>
             *
             * @implements CollectionResolver<GithubHandover>
             */
            class extends GithubHandoverResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<GithubHandover>): LengthAwarePaginator<int, GithubHandover>  $read
     * @return GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>>&PaginatorResolver<GithubHandover>
     */
    protected static function makePaginator(Closure $read): GithubHandoverResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>>
             *
             * @implements PaginatorResolver<GithubHandover>
             */
            class extends GithubHandoverResolver implements PaginatorResolver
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
        $query = $this->readQuery(GithubHandover::query());

        return $this->readFrom($query);
    }
}
