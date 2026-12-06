<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\Agent;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentResolver;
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
 * The standard makers of AgentResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Agent>
 *
 * @phpstan-type AgentRecordResult AgentResolver<Agent>&RecordResolver<Agent>
 * @phpstan-type AgentOptionResult AgentResolver<Option<Agent>>&OptionResolver<Agent>
 * @phpstan-type AgentCollectionResult AgentResolver<Collection<int, Agent>>&CollectionResolver<Agent>
 * @phpstan-type AgentPaginatorResult AgentResolver<LengthAwarePaginator<int, Agent>>&PaginatorResolver<Agent>
 */
trait AgentResolverMakers
{
    /**
     * @use ResolvesRecords<Agent, AgentRecordResult, AgentOptionResult, AgentCollectionResult, AgentPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentResolver<Agent> & RecordResolver<Agent>
     */
    protected static function scopeOneById(string $id): AgentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentResolver<Option<Agent>> & OptionResolver<Agent>
     */
    protected static function scopeOptionalById(string $id): AgentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>
     */
    protected static function scopeManyById(string ...$ids): AgentResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Agent>): mixed) | RecordScope<Agent>  $scope
     * @return AgentResolver<Agent> & RecordResolver<Agent>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Agent>): mixed) | RecordScope<Agent>  $scope
     * @return AgentResolver<Option<Agent>> & OptionResolver<Agent>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Agent>): mixed) | RecordScope<Agent>  $scope
     * @return AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Agent>): mixed) | RecordScope<Agent>  $scope
     * @return AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentResolver&PaginatorResolver {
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
     * A resolver of Agent records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Agent>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Agent>
     */
    public static function modelClass(): string
    {
        return Agent::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Agent::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Agent::class);
    }

    /**
     * @param  Closure(JournalBuilder<Agent>): Agent  $read
     * @return AgentResolver<Agent>&RecordResolver<Agent>
     */
    protected static function makeRecord(Closure $read): AgentResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AgentResolver<Agent>
             *
             * @implements RecordResolver<Agent>
             */
            class extends AgentResolver implements RecordResolver
            {
                final public function resolve(): Agent
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Agent>): Option<Agent>  $read
     * @return AgentResolver<Option<Agent>>&OptionResolver<Agent>
     */
    protected static function makeOption(Closure $read): AgentResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentResolver<Option<Agent>>
             *
             * @implements OptionResolver<Agent>
             */
            class extends AgentResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Agent>): Collection<int, Agent>  $read
     * @return AgentResolver<Collection<int, Agent>>&CollectionResolver<Agent>
     */
    protected static function makeCollection(Closure $read): AgentResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentResolver<Collection<int, Agent>>
             *
             * @implements CollectionResolver<Agent>
             */
            class extends AgentResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Agent>): LengthAwarePaginator<int, Agent>  $read
     * @return AgentResolver<LengthAwarePaginator<int, Agent>>&PaginatorResolver<Agent>
     */
    protected static function makePaginator(Closure $read): AgentResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentResolver<LengthAwarePaginator<int, Agent>>
             *
             * @implements PaginatorResolver<Agent>
             */
            class extends AgentResolver implements PaginatorResolver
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
        $query = $this->readQuery(Agent::query());

        return $this->readFrom($query);
    }
}
