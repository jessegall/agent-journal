<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\AgentStackRecord;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentStackRecordResolver;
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
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of AgentStackRecordResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AgentStackRecord>
 *
 * @phpstan-type AgentStackRecordRecordResult AgentStackRecordResolver<AgentStackRecord>&RecordResolver<AgentStackRecord>
 * @phpstan-type AgentStackRecordOptionResult AgentStackRecordResolver<Option<AgentStackRecord>>&OptionResolver<AgentStackRecord>
 * @phpstan-type AgentStackRecordCollectionResult AgentStackRecordResolver<Collection<int, AgentStackRecord>>&CollectionResolver<AgentStackRecord>
 * @phpstan-type AgentStackRecordPaginatorResult AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>>&PaginatorResolver<AgentStackRecord>
 */
trait AgentStackRecordResolverMakers
{
    /**
     * @use ResolvesRecords<AgentStackRecord, AgentStackRecordRecordResult, AgentStackRecordOptionResult, AgentStackRecordCollectionResult, AgentStackRecordPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>
     */
    protected static function scopeOneById(string $id): AgentStackRecordResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>
     */
    protected static function scopeOptionalById(string $id): AgentStackRecordResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>
     */
    protected static function scopeManyById(string ...$ids): AgentStackRecordResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentStackRecordResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentStackRecordResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentStackRecordResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentStackRecordResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentStackRecordResolver&PaginatorResolver {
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
     * The read is given the AgentStackRecord records the caller may read.
     *
     * @param  Closure(JournalBuilder<AgentStackRecord>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<AgentStackRecord>
     */
    public static function modelClass(): string
    {
        return AgentStackRecord::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AgentStackRecord::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AgentStackRecord::class);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStackRecord>): AgentStackRecord  $read
     * @return AgentStackRecordResolver<AgentStackRecord>&RecordResolver<AgentStackRecord>
     */
    protected static function makeRecord(Closure $read): AgentStackRecordResolver&RecordResolver
    {
        return new
            /**
             * @extends AgentStackRecordResolver<AgentStackRecord>
             *
             * @implements RecordResolver<AgentStackRecord>
             */
            class($read) extends AgentStackRecordResolver implements RecordResolver
            {
                final public function resolve(): AgentStackRecord
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<AgentStackRecord>): Option<AgentStackRecord>  $read
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>&OptionResolver<AgentStackRecord>
     */
    protected static function makeOption(Closure $read): AgentStackRecordResolver&OptionResolver
    {
        return new
            /**
             * @extends AgentStackRecordResolver<Option<AgentStackRecord>>
             *
             * @implements OptionResolver<AgentStackRecord>
             */
            class($read) extends AgentStackRecordResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<AgentStackRecord>): Collection<int, AgentStackRecord>  $read
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>>&CollectionResolver<AgentStackRecord>
     */
    protected static function makeCollection(Closure $read): AgentStackRecordResolver&CollectionResolver
    {
        return new
            /**
             * @extends AgentStackRecordResolver<Collection<int, AgentStackRecord>>
             *
             * @implements CollectionResolver<AgentStackRecord>
             */
            class($read) extends AgentStackRecordResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<AgentStackRecord>): LengthAwarePaginator<int, AgentStackRecord>  $read
     * @return AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>>&PaginatorResolver<AgentStackRecord>
     */
    protected static function makePaginator(Closure $read): AgentStackRecordResolver&PaginatorResolver
    {
        return new
            /**
             * @extends AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>>
             *
             * @implements PaginatorResolver<AgentStackRecord>
             */
            class($read) extends AgentStackRecordResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(AgentStackRecord::query());

        return ($this->read)($query);
    }
}
