<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\AgentSession;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentSessionResolver;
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
 * The standard makers of AgentSessionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AgentSession>
 *
 * @phpstan-type AgentSessionRecordResult AgentSessionResolver<AgentSession>&RecordResolver<AgentSession>
 * @phpstan-type AgentSessionOptionResult AgentSessionResolver<Option<AgentSession>>&OptionResolver<AgentSession>
 * @phpstan-type AgentSessionCollectionResult AgentSessionResolver<Collection<int, AgentSession>>&CollectionResolver<AgentSession>
 * @phpstan-type AgentSessionPaginatorResult AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>&PaginatorResolver<AgentSession>
 */
trait AgentSessionResolverMakers
{
    /**
     * @use ResolvesRecords<AgentSession, AgentSessionRecordResult, AgentSessionOptionResult, AgentSessionCollectionResult, AgentSessionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>
     */
    protected static function scopeOneById(string $id): AgentSessionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>
     */
    protected static function scopeOptionalById(string $id): AgentSessionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>
     */
    protected static function scopeManyById(string ...$ids): AgentSessionResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentSessionResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentSessionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<Option<AgentSession>> & OptionResolver<AgentSession>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentSessionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<Collection<int, AgentSession>> & CollectionResolver<AgentSession>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentSessionResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentSession>): mixed) | RecordScope<AgentSession>  $scope
     * @return AgentSessionResolver<LengthAwarePaginator<int, AgentSession>> & PaginatorResolver<AgentSession>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentSessionResolver&PaginatorResolver {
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
     * A resolver of AgentSession records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AgentSession>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends AgentSessionResolver<AgentSession>
             *
             * @implements RecordResolver<AgentSession>
             */
            class extends AgentSessionResolver implements RecordResolver
            {
                final public function resolve(): AgentSession
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentSession>): Option<AgentSession>  $read
     * @return AgentSessionResolver<Option<AgentSession>>&OptionResolver<AgentSession>
     */
    protected static function makeOption(Closure $read): AgentSessionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentSessionResolver<Option<AgentSession>>
             *
             * @implements OptionResolver<AgentSession>
             */
            class extends AgentSessionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentSession>): Collection<int, AgentSession>  $read
     * @return AgentSessionResolver<Collection<int, AgentSession>>&CollectionResolver<AgentSession>
     */
    protected static function makeCollection(Closure $read): AgentSessionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentSessionResolver<Collection<int, AgentSession>>
             *
             * @implements CollectionResolver<AgentSession>
             */
            class extends AgentSessionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentSession>): LengthAwarePaginator<int, AgentSession>  $read
     * @return AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>&PaginatorResolver<AgentSession>
     */
    protected static function makePaginator(Closure $read): AgentSessionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>
             *
             * @implements PaginatorResolver<AgentSession>
             */
            class extends AgentSessionResolver implements PaginatorResolver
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
        $query = $this->readQuery(AgentSession::query());

        return $this->readFrom($query);
    }
}
