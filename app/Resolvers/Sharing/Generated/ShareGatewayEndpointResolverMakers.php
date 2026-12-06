<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\ShareGatewayEndpointResolver;
use App\Sharing\Models\ShareGatewayEndpoint;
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
 * The standard makers of ShareGatewayEndpointResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ShareGatewayEndpoint>
 *
 * @phpstan-type ShareGatewayEndpointRecordResult ShareGatewayEndpointResolver<ShareGatewayEndpoint>&RecordResolver<ShareGatewayEndpoint>
 * @phpstan-type ShareGatewayEndpointOptionResult ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>>&OptionResolver<ShareGatewayEndpoint>
 * @phpstan-type ShareGatewayEndpointCollectionResult ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>>&CollectionResolver<ShareGatewayEndpoint>
 * @phpstan-type ShareGatewayEndpointPaginatorResult ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>>&PaginatorResolver<ShareGatewayEndpoint>
 */
trait ShareGatewayEndpointResolverMakers
{
    /**
     * @use ResolvesRecords<ShareGatewayEndpoint, ShareGatewayEndpointRecordResult, ShareGatewayEndpointOptionResult, ShareGatewayEndpointCollectionResult, ShareGatewayEndpointPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>
     */
    protected static function scopeOneById(string $id): ShareGatewayEndpointResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>
     */
    protected static function scopeOptionalById(string $id): ShareGatewayEndpointResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>
     */
    protected static function scopeManyById(string ...$ids): ShareGatewayEndpointResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ShareGatewayEndpointResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayEndpoint>): mixed) | RecordScope<ShareGatewayEndpoint>  $scope
     * @return ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>
     */
    public static function oneInScope(callable|RecordScope $scope): ShareGatewayEndpointResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayEndpoint>): mixed) | RecordScope<ShareGatewayEndpoint>  $scope
     * @return ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>
     */
    public static function optionalInScope(callable|RecordScope $scope): ShareGatewayEndpointResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayEndpoint>): mixed) | RecordScope<ShareGatewayEndpoint>  $scope
     * @return ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>
     */
    public static function manyInScope(callable|RecordScope $scope): ShareGatewayEndpointResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ShareGatewayEndpoint>): mixed) | RecordScope<ShareGatewayEndpoint>  $scope
     * @return ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ShareGatewayEndpointResolver&PaginatorResolver {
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
     * The read is given the ShareGatewayEndpoint records the caller may read.
     *
     * @param  Closure(JournalBuilder<ShareGatewayEndpoint>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<ShareGatewayEndpoint>
     */
    public static function modelClass(): string
    {
        return ShareGatewayEndpoint::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ShareGatewayEndpoint::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ShareGatewayEndpoint::class);
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayEndpoint>): ShareGatewayEndpoint  $read
     * @return ShareGatewayEndpointResolver<ShareGatewayEndpoint>&RecordResolver<ShareGatewayEndpoint>
     */
    protected static function makeRecord(Closure $read): ShareGatewayEndpointResolver&RecordResolver
    {
        return new
            /**
             * @extends ShareGatewayEndpointResolver<ShareGatewayEndpoint>
             *
             * @implements RecordResolver<ShareGatewayEndpoint>
             */
            class($read) extends ShareGatewayEndpointResolver implements RecordResolver
            {
                final public function resolve(): ShareGatewayEndpoint
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayEndpoint>): Option<ShareGatewayEndpoint>  $read
     * @return ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>>&OptionResolver<ShareGatewayEndpoint>
     */
    protected static function makeOption(Closure $read): ShareGatewayEndpointResolver&OptionResolver
    {
        return new
            /**
             * @extends ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>>
             *
             * @implements OptionResolver<ShareGatewayEndpoint>
             */
            class($read) extends ShareGatewayEndpointResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayEndpoint>): Collection<int, ShareGatewayEndpoint>  $read
     * @return ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>>&CollectionResolver<ShareGatewayEndpoint>
     */
    protected static function makeCollection(Closure $read): ShareGatewayEndpointResolver&CollectionResolver
    {
        return new
            /**
             * @extends ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>>
             *
             * @implements CollectionResolver<ShareGatewayEndpoint>
             */
            class($read) extends ShareGatewayEndpointResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ShareGatewayEndpoint>): LengthAwarePaginator<int, ShareGatewayEndpoint>  $read
     * @return ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>>&PaginatorResolver<ShareGatewayEndpoint>
     */
    protected static function makePaginator(Closure $read): ShareGatewayEndpointResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>>
             *
             * @implements PaginatorResolver<ShareGatewayEndpoint>
             */
            class($read) extends ShareGatewayEndpointResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ShareGatewayEndpoint::query());

        return ($this->read)($query);
    }
}
