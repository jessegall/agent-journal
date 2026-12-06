<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\ReaderPosition;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\ReaderPositionResolver;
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
 * The standard makers of ReaderPositionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ReaderPosition>
 *
 * @phpstan-type ReaderPositionRecordResult ReaderPositionResolver<ReaderPosition>&RecordResolver<ReaderPosition>
 * @phpstan-type ReaderPositionOptionResult ReaderPositionResolver<Option<ReaderPosition>>&OptionResolver<ReaderPosition>
 * @phpstan-type ReaderPositionCollectionResult ReaderPositionResolver<Collection<int, ReaderPosition>>&CollectionResolver<ReaderPosition>
 * @phpstan-type ReaderPositionPaginatorResult ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>>&PaginatorResolver<ReaderPosition>
 */
trait ReaderPositionResolverMakers
{
    /**
     * @use ResolvesRecords<ReaderPosition, ReaderPositionRecordResult, ReaderPositionOptionResult, ReaderPositionCollectionResult, ReaderPositionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>
     */
    protected static function scopeOneById(string $id): ReaderPositionResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>
     */
    protected static function scopeOptionalById(string $id): ReaderPositionResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>
     */
    protected static function scopeManyById(string ...$ids): ReaderPositionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ReaderPositionResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderPosition>): mixed) | RecordScope<ReaderPosition>  $scope
     * @return ReaderPositionResolver<ReaderPosition> & RecordResolver<ReaderPosition>
     */
    public static function oneInScope(callable|RecordScope $scope): ReaderPositionResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderPosition>): mixed) | RecordScope<ReaderPosition>  $scope
     * @return ReaderPositionResolver<Option<ReaderPosition>> & OptionResolver<ReaderPosition>
     */
    public static function optionalInScope(callable|RecordScope $scope): ReaderPositionResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderPosition>): mixed) | RecordScope<ReaderPosition>  $scope
     * @return ReaderPositionResolver<Collection<int, ReaderPosition>> & CollectionResolver<ReaderPosition>
     */
    public static function manyInScope(callable|RecordScope $scope): ReaderPositionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ReaderPosition>): mixed) | RecordScope<ReaderPosition>  $scope
     * @return ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>> & PaginatorResolver<ReaderPosition>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ReaderPositionResolver&PaginatorResolver {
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
     * The read is given the ReaderPosition records the caller may read.
     *
     * @param  Closure(JournalBuilder<ReaderPosition>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<ReaderPosition>
     */
    public static function modelClass(): string
    {
        return ReaderPosition::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ReaderPosition::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ReaderPosition::class);
    }

    /**
     * @param  Closure(JournalBuilder<ReaderPosition>): ReaderPosition  $read
     * @return ReaderPositionResolver<ReaderPosition>&RecordResolver<ReaderPosition>
     */
    protected static function makeRecord(Closure $read): ReaderPositionResolver&RecordResolver
    {
        return new
            /**
             * @extends ReaderPositionResolver<ReaderPosition>
             *
             * @implements RecordResolver<ReaderPosition>
             */
            class($read) extends ReaderPositionResolver implements RecordResolver
            {
                final public function resolve(): ReaderPosition
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ReaderPosition>): Option<ReaderPosition>  $read
     * @return ReaderPositionResolver<Option<ReaderPosition>>&OptionResolver<ReaderPosition>
     */
    protected static function makeOption(Closure $read): ReaderPositionResolver&OptionResolver
    {
        return new
            /**
             * @extends ReaderPositionResolver<Option<ReaderPosition>>
             *
             * @implements OptionResolver<ReaderPosition>
             */
            class($read) extends ReaderPositionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ReaderPosition>): Collection<int, ReaderPosition>  $read
     * @return ReaderPositionResolver<Collection<int, ReaderPosition>>&CollectionResolver<ReaderPosition>
     */
    protected static function makeCollection(Closure $read): ReaderPositionResolver&CollectionResolver
    {
        return new
            /**
             * @extends ReaderPositionResolver<Collection<int, ReaderPosition>>
             *
             * @implements CollectionResolver<ReaderPosition>
             */
            class($read) extends ReaderPositionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ReaderPosition>): LengthAwarePaginator<int, ReaderPosition>  $read
     * @return ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>>&PaginatorResolver<ReaderPosition>
     */
    protected static function makePaginator(Closure $read): ReaderPositionResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ReaderPositionResolver<LengthAwarePaginator<int, ReaderPosition>>
             *
             * @implements PaginatorResolver<ReaderPosition>
             */
            class($read) extends ReaderPositionResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ReaderPosition::query());

        return ($this->read)($query);
    }
}
