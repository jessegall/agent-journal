<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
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
 * The standard makers of SessionTurnResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SessionTurn>
 *
 * @phpstan-type SessionTurnRecordResult SessionTurnResolver<SessionTurn>&RecordResolver<SessionTurn>
 * @phpstan-type SessionTurnOptionResult SessionTurnResolver<Option<SessionTurn>>&OptionResolver<SessionTurn>
 * @phpstan-type SessionTurnCollectionResult SessionTurnResolver<Collection<int, SessionTurn>>&CollectionResolver<SessionTurn>
 * @phpstan-type SessionTurnPaginatorResult SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>>&PaginatorResolver<SessionTurn>
 */
trait SessionTurnResolverMakers
{
    /**
     * @use ResolvesRecords<SessionTurn, SessionTurnRecordResult, SessionTurnOptionResult, SessionTurnCollectionResult, SessionTurnPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>
     */
    protected static function scopeOneById(string $id): SessionTurnResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>
     */
    protected static function scopeOptionalById(string $id): SessionTurnResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>
     */
    protected static function scopeManyById(string ...$ids): SessionTurnResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SessionTurnResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<SessionTurn> & RecordResolver<SessionTurn>
     */
    public static function oneInScope(callable|RecordScope $scope): SessionTurnResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<Option<SessionTurn>> & OptionResolver<SessionTurn>
     */
    public static function optionalInScope(callable|RecordScope $scope): SessionTurnResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<Collection<int, SessionTurn>> & CollectionResolver<SessionTurn>
     */
    public static function manyInScope(callable|RecordScope $scope): SessionTurnResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SessionTurn>): mixed) | RecordScope<SessionTurn>  $scope
     * @return SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>> & PaginatorResolver<SessionTurn>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SessionTurnResolver&PaginatorResolver {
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
     * The read is given the SessionTurn records the caller may read.
     *
     * @param  Closure(JournalBuilder<SessionTurn>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<SessionTurn>
     */
    public static function modelClass(): string
    {
        return SessionTurn::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SessionTurn::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SessionTurn::class);
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): SessionTurn  $read
     * @return SessionTurnResolver<SessionTurn>&RecordResolver<SessionTurn>
     */
    protected static function makeRecord(Closure $read): SessionTurnResolver&RecordResolver
    {
        return new
            /**
             * @extends SessionTurnResolver<SessionTurn>
             *
             * @implements RecordResolver<SessionTurn>
             */
            class($read) extends SessionTurnResolver implements RecordResolver
            {
                final public function resolve(): SessionTurn
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): Option<SessionTurn>  $read
     * @return SessionTurnResolver<Option<SessionTurn>>&OptionResolver<SessionTurn>
     */
    protected static function makeOption(Closure $read): SessionTurnResolver&OptionResolver
    {
        return new
            /**
             * @extends SessionTurnResolver<Option<SessionTurn>>
             *
             * @implements OptionResolver<SessionTurn>
             */
            class($read) extends SessionTurnResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): Collection<int, SessionTurn>  $read
     * @return SessionTurnResolver<Collection<int, SessionTurn>>&CollectionResolver<SessionTurn>
     */
    protected static function makeCollection(Closure $read): SessionTurnResolver&CollectionResolver
    {
        return new
            /**
             * @extends SessionTurnResolver<Collection<int, SessionTurn>>
             *
             * @implements CollectionResolver<SessionTurn>
             */
            class($read) extends SessionTurnResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SessionTurn>): LengthAwarePaginator<int, SessionTurn>  $read
     * @return SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>>&PaginatorResolver<SessionTurn>
     */
    protected static function makePaginator(Closure $read): SessionTurnResolver&PaginatorResolver
    {
        return new
            /**
             * @extends SessionTurnResolver<LengthAwarePaginator<int, SessionTurn>>
             *
             * @implements PaginatorResolver<SessionTurn>
             */
            class($read) extends SessionTurnResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(SessionTurn::query());

        return ($this->read)($query);
    }
}
