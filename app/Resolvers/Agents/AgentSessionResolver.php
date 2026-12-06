<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\Scopes\VisibleSessionScope;
use App\Resolvers\Agents\Scopes\VisibleSessionsScope;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use App\Support\Resolver\Resolver;
use App\Support\Resolver\ScopeFactory;
use Closure;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentSession records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @phpstan-type AgentSessionRecordResult AgentSessionResolver<AgentSession>&RecordResolver<AgentSession>
 * @phpstan-type AgentSessionOptionResult AgentSessionResolver<Option<AgentSession>>&OptionResolver<AgentSession>
 * @phpstan-type AgentSessionCollectionResult AgentSessionResolver<Collection<int, AgentSession>>&CollectionResolver<AgentSession>
 * @phpstan-type AgentSessionPaginatorResult AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>&PaginatorResolver<AgentSession>
 *
 * @implements ResolvesRecordsContract<AgentSession>
 */
abstract class AgentSessionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResolvesRecords<AgentSession, AgentSessionRecordResult, AgentSessionOptionResult, AgentSessionCollectionResult, AgentSessionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>
     */
    public static function oneById(string $id): AgentSessionResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>
     */
    public static function optionalById(string $id): AgentSessionResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>
     */
    public static function manyById(string ...$ids): AgentSessionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(array_values($ids)));
    }

    /**
     * @return AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>
     */
    public static function pageById(RecordPage $page, string ...$ids): AgentSessionResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, array_values($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentSessionResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentSessionResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentSessionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentSessionResolver&PaginatorResolver {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
    }

    /**
     * The newest sessions the actor of this request may see.
     *
     * @return AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>
     */
    public static function visible(): AgentSessionResolver&CollectionResolver
    {
        $visibleSessions = ScopeFactory::make(VisibleSessionsScope::class);

        return self::withScope($visibleSessions)->many();
    }

    /**
     * One session the actor of this request may see; any other is refused alike.
     *
     * @return AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>
     */
    public static function oneVisible(string $sessionId): AgentSessionResolver&RecordResolver
    {
        $visibleSession = ScopeFactory::make(VisibleSessionScope::class, ['sessionId' => $sessionId]);

        return self::withScope($visibleSession)->one();
    }

    /**
     * The read is given the AgentSession records the caller may read.
     *
     * @param  Closure(JournalBuilder<AgentSession>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<AgentSession>
     */
    public static function modelClass(): string
    {
        return AgentSession::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AgentSession::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AgentSession::class);
    }

    /**
     * @param  Closure(JournalBuilder<AgentSession>): AgentSession  $read
     * @return AgentSessionResolver<AgentSession>&RecordResolver<AgentSession>
     */
    protected static function makeRecord(Closure $read): AgentSessionResolver&RecordResolver
    {
        return new
            /**
             * @extends AgentSessionResolver<AgentSession>
             *
             * @implements RecordResolver<AgentSession>
             */
            class($read) extends AgentSessionResolver implements RecordResolver
            {
                final public function resolve(): AgentSession
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<AgentSession>): Option<AgentSession>  $read
     * @return AgentSessionResolver<Option<AgentSession>>&OptionResolver<AgentSession>
     */
    protected static function makeOption(Closure $read): AgentSessionResolver&OptionResolver
    {
        return new
            /**
             * @extends AgentSessionResolver<Option<AgentSession>>
             *
             * @implements OptionResolver<AgentSession>
             */
            class($read) extends AgentSessionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<AgentSession>): Collection<int, AgentSession>  $read
     * @return AgentSessionResolver<Collection<int, AgentSession>>&CollectionResolver<AgentSession>
     */
    protected static function makeCollection(Closure $read): AgentSessionResolver&CollectionResolver
    {
        return new
            /**
             * @extends AgentSessionResolver<Collection<int, AgentSession>>
             *
             * @implements CollectionResolver<AgentSession>
             */
            class($read) extends AgentSessionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<AgentSession>): LengthAwarePaginator<int, AgentSession>  $read
     * @return AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>&PaginatorResolver<AgentSession>
     */
    protected static function makePaginator(Closure $read): AgentSessionResolver&PaginatorResolver
    {
        return new
            /**
             * @extends AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>
             *
             * @implements PaginatorResolver<AgentSession>
             */
            class($read) extends AgentSessionResolver implements PaginatorResolver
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
        return ($this->read)(AgentSession::query());
    }
}
