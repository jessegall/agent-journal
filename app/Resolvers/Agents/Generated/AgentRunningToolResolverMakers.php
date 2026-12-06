<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\AgentRunningTool;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentRunningToolResolver;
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
 * The standard makers of AgentRunningToolResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AgentRunningTool>
 *
 * @phpstan-type AgentRunningToolRecordResult AgentRunningToolResolver<AgentRunningTool>&RecordResolver<AgentRunningTool>
 * @phpstan-type AgentRunningToolOptionResult AgentRunningToolResolver<Option<AgentRunningTool>>&OptionResolver<AgentRunningTool>
 * @phpstan-type AgentRunningToolCollectionResult AgentRunningToolResolver<Collection<int, AgentRunningTool>>&CollectionResolver<AgentRunningTool>
 * @phpstan-type AgentRunningToolPaginatorResult AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>>&PaginatorResolver<AgentRunningTool>
 */
trait AgentRunningToolResolverMakers
{
    /**
     * @use ResolvesRecords<AgentRunningTool, AgentRunningToolRecordResult, AgentRunningToolOptionResult, AgentRunningToolCollectionResult, AgentRunningToolPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>
     */
    protected static function scopeOneById(string $id): AgentRunningToolResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>
     */
    protected static function scopeOptionalById(string $id): AgentRunningToolResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>
     */
    protected static function scopeManyById(string ...$ids): AgentRunningToolResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentRunningToolResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRunningTool>): mixed) | RecordScope<AgentRunningTool>  $scope
     * @return AgentRunningToolResolver<AgentRunningTool> & RecordResolver<AgentRunningTool>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentRunningToolResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRunningTool>): mixed) | RecordScope<AgentRunningTool>  $scope
     * @return AgentRunningToolResolver<Option<AgentRunningTool>> & OptionResolver<AgentRunningTool>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentRunningToolResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRunningTool>): mixed) | RecordScope<AgentRunningTool>  $scope
     * @return AgentRunningToolResolver<Collection<int, AgentRunningTool>> & CollectionResolver<AgentRunningTool>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentRunningToolResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRunningTool>): mixed) | RecordScope<AgentRunningTool>  $scope
     * @return AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>> & PaginatorResolver<AgentRunningTool>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentRunningToolResolver&PaginatorResolver {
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
     * A resolver of AgentRunningTool records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AgentRunningTool>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<AgentRunningTool>
     */
    public static function modelClass(): string
    {
        return AgentRunningTool::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AgentRunningTool::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AgentRunningTool::class);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRunningTool>): AgentRunningTool  $read
     * @return AgentRunningToolResolver<AgentRunningTool>&RecordResolver<AgentRunningTool>
     */
    protected static function makeRecord(Closure $read): AgentRunningToolResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AgentRunningToolResolver<AgentRunningTool>
             *
             * @implements RecordResolver<AgentRunningTool>
             */
            class extends AgentRunningToolResolver implements RecordResolver
            {
                final public function resolve(): AgentRunningTool
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRunningTool>): Option<AgentRunningTool>  $read
     * @return AgentRunningToolResolver<Option<AgentRunningTool>>&OptionResolver<AgentRunningTool>
     */
    protected static function makeOption(Closure $read): AgentRunningToolResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentRunningToolResolver<Option<AgentRunningTool>>
             *
             * @implements OptionResolver<AgentRunningTool>
             */
            class extends AgentRunningToolResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRunningTool>): Collection<int, AgentRunningTool>  $read
     * @return AgentRunningToolResolver<Collection<int, AgentRunningTool>>&CollectionResolver<AgentRunningTool>
     */
    protected static function makeCollection(Closure $read): AgentRunningToolResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentRunningToolResolver<Collection<int, AgentRunningTool>>
             *
             * @implements CollectionResolver<AgentRunningTool>
             */
            class extends AgentRunningToolResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRunningTool>): LengthAwarePaginator<int, AgentRunningTool>  $read
     * @return AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>>&PaginatorResolver<AgentRunningTool>
     */
    protected static function makePaginator(Closure $read): AgentRunningToolResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentRunningToolResolver<LengthAwarePaginator<int, AgentRunningTool>>
             *
             * @implements PaginatorResolver<AgentRunningTool>
             */
            class extends AgentRunningToolResolver implements PaginatorResolver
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
        $query = $this->readQuery(AgentRunningTool::query());

        return $this->readFrom($query);
    }
}
