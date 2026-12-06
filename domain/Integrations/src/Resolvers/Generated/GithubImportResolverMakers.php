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
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of GithubImportResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<GithubImport>
 *
 * @phpstan-type GithubImportRecordResult GithubImportResolver<GithubImport>&RecordResolver<GithubImport>
 * @phpstan-type GithubImportOptionResult GithubImportResolver<Option<GithubImport>>&OptionResolver<GithubImport>
 * @phpstan-type GithubImportCollectionResult GithubImportResolver<Collection<int, GithubImport>>&CollectionResolver<GithubImport>
 * @phpstan-type GithubImportPaginatorResult GithubImportResolver<LengthAwarePaginator<int, GithubImport>>&PaginatorResolver<GithubImport>
 */
trait GithubImportResolverMakers
{
    /**
     * @use ResolvesRecords<GithubImport, GithubImportRecordResult, GithubImportOptionResult, GithubImportCollectionResult, GithubImportPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return GithubImportResolver<GithubImport> & RecordResolver<GithubImport>
     */
    protected static function scopeOneById(string $id): GithubImportResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>
     */
    protected static function scopeOptionalById(string $id): GithubImportResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>
     */
    protected static function scopeManyById(string ...$ids): GithubImportResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): GithubImportResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<GithubImport>): mixed) | RecordScope<GithubImport>  $scope
     * @return GithubImportResolver<GithubImport> & RecordResolver<GithubImport>
     */
    public static function oneInScope(callable|RecordScope $scope): GithubImportResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubImport>): mixed) | RecordScope<GithubImport>  $scope
     * @return GithubImportResolver<Option<GithubImport>> & OptionResolver<GithubImport>
     */
    public static function optionalInScope(callable|RecordScope $scope): GithubImportResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubImport>): mixed) | RecordScope<GithubImport>  $scope
     * @return GithubImportResolver<Collection<int, GithubImport>> & CollectionResolver<GithubImport>
     */
    public static function manyInScope(callable|RecordScope $scope): GithubImportResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<GithubImport>): mixed) | RecordScope<GithubImport>  $scope
     * @return GithubImportResolver<LengthAwarePaginator<int, GithubImport>> & PaginatorResolver<GithubImport>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): GithubImportResolver&PaginatorResolver {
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
     * The read is given the GithubImport records the caller may read.
     *
     * @param  Closure(JournalBuilder<GithubImport>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<GithubImport>
     */
    public static function modelClass(): string
    {
        return GithubImport::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(GithubImport::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(GithubImport::class);
    }

    /**
     * @param  Closure(JournalBuilder<GithubImport>): GithubImport  $read
     * @return GithubImportResolver<GithubImport>&RecordResolver<GithubImport>
     */
    protected static function makeRecord(Closure $read): GithubImportResolver&RecordResolver
    {
        return new
            /**
             * @extends GithubImportResolver<GithubImport>
             *
             * @implements RecordResolver<GithubImport>
             */
            class($read) extends GithubImportResolver implements RecordResolver
            {
                final public function resolve(): GithubImport
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<GithubImport>): Option<GithubImport>  $read
     * @return GithubImportResolver<Option<GithubImport>>&OptionResolver<GithubImport>
     */
    protected static function makeOption(Closure $read): GithubImportResolver&OptionResolver
    {
        return new
            /**
             * @extends GithubImportResolver<Option<GithubImport>>
             *
             * @implements OptionResolver<GithubImport>
             */
            class($read) extends GithubImportResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<GithubImport>): Collection<int, GithubImport>  $read
     * @return GithubImportResolver<Collection<int, GithubImport>>&CollectionResolver<GithubImport>
     */
    protected static function makeCollection(Closure $read): GithubImportResolver&CollectionResolver
    {
        return new
            /**
             * @extends GithubImportResolver<Collection<int, GithubImport>>
             *
             * @implements CollectionResolver<GithubImport>
             */
            class($read) extends GithubImportResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<GithubImport>): LengthAwarePaginator<int, GithubImport>  $read
     * @return GithubImportResolver<LengthAwarePaginator<int, GithubImport>>&PaginatorResolver<GithubImport>
     */
    protected static function makePaginator(Closure $read): GithubImportResolver&PaginatorResolver
    {
        return new
            /**
             * @extends GithubImportResolver<LengthAwarePaginator<int, GithubImport>>
             *
             * @implements PaginatorResolver<GithubImport>
             */
            class($read) extends GithubImportResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(GithubImport::query());

        return ($this->read)($query);
    }
}
