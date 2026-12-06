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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>
     */
    protected static function scopeOptionalById(string $id): GithubHandoverResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>
     */
    protected static function scopeManyById(string ...$ids): GithubHandoverResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): GithubHandoverResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover>
     */
    public static function oneInScope(callable|RecordScope $scope): GithubHandoverResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>
     */
    public static function optionalInScope(callable|RecordScope $scope): GithubHandoverResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>
     */
    public static function manyInScope(callable|RecordScope $scope): GithubHandoverResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubHandover>): mixed) | RecordScope<GithubHandover>  $scope
     * @return GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): GithubHandoverResolver&PaginatorResolver {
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
     * The read is given the GithubHandover records the caller may read.
     *
     * @param  Closure(JournalBuilder<GithubHandover>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends GithubHandoverResolver<GithubHandover>
             *
             * @implements RecordResolver<GithubHandover>
             */
            class($read) extends GithubHandoverResolver implements RecordResolver
            {
                final public function resolve(): GithubHandover
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<GithubHandover>): Option<GithubHandover>  $read
     * @return GithubHandoverResolver<Option<GithubHandover>>&OptionResolver<GithubHandover>
     */
    protected static function makeOption(Closure $read): GithubHandoverResolver&OptionResolver
    {
        return new
            /**
             * @extends GithubHandoverResolver<Option<GithubHandover>>
             *
             * @implements OptionResolver<GithubHandover>
             */
            class($read) extends GithubHandoverResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<GithubHandover>): Collection<int, GithubHandover>  $read
     * @return GithubHandoverResolver<Collection<int, GithubHandover>>&CollectionResolver<GithubHandover>
     */
    protected static function makeCollection(Closure $read): GithubHandoverResolver&CollectionResolver
    {
        return new
            /**
             * @extends GithubHandoverResolver<Collection<int, GithubHandover>>
             *
             * @implements CollectionResolver<GithubHandover>
             */
            class($read) extends GithubHandoverResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<GithubHandover>): LengthAwarePaginator<int, GithubHandover>  $read
     * @return GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>>&PaginatorResolver<GithubHandover>
     */
    protected static function makePaginator(Closure $read): GithubHandoverResolver&PaginatorResolver
    {
        return new
            /**
             * @extends GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>>
             *
             * @implements PaginatorResolver<GithubHandover>
             */
            class($read) extends GithubHandoverResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(GithubHandover::query());

        return ($this->read)($query);
    }
}
