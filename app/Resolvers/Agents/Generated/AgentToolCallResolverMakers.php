<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\AgentToolCall;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentToolCallResolver;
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
 * The standard makers of AgentToolCallResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AgentToolCall>
 *
 * @phpstan-type AgentToolCallRecordResult AgentToolCallResolver<AgentToolCall>&RecordResolver<AgentToolCall>
 * @phpstan-type AgentToolCallOptionResult AgentToolCallResolver<Option<AgentToolCall>>&OptionResolver<AgentToolCall>
 * @phpstan-type AgentToolCallCollectionResult AgentToolCallResolver<Collection<int, AgentToolCall>>&CollectionResolver<AgentToolCall>
 * @phpstan-type AgentToolCallPaginatorResult AgentToolCallResolver<LengthAwarePaginator<int, AgentToolCall>>&PaginatorResolver<AgentToolCall>
 */
trait AgentToolCallResolverMakers
{
    /**
     * @use ResolvesRecords<AgentToolCall, AgentToolCallRecordResult, AgentToolCallOptionResult, AgentToolCallCollectionResult, AgentToolCallPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentToolCallResolver<AgentToolCall> & RecordResolver<AgentToolCall>
     */
    protected static function scopeOneById(string $id): AgentToolCallResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentToolCallResolver<Option<AgentToolCall>> & OptionResolver<AgentToolCall>
     */
    protected static function scopeOptionalById(string $id): AgentToolCallResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentToolCallResolver<Collection<int, AgentToolCall>> & CollectionResolver<AgentToolCall>
     */
    protected static function scopeManyById(string ...$ids): AgentToolCallResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AgentToolCallResolver<LengthAwarePaginator<int, AgentToolCall>> & PaginatorResolver<AgentToolCall>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentToolCallResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<AgentToolCall>): mixed) | RecordScope<AgentToolCall>  $scope
     * @return AgentToolCallResolver<AgentToolCall> & RecordResolver<AgentToolCall>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentToolCallResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentToolCall>): mixed) | RecordScope<AgentToolCall>  $scope
     * @return AgentToolCallResolver<Option<AgentToolCall>> & OptionResolver<AgentToolCall>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentToolCallResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentToolCall>): mixed) | RecordScope<AgentToolCall>  $scope
     * @return AgentToolCallResolver<Collection<int, AgentToolCall>> & CollectionResolver<AgentToolCall>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentToolCallResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentToolCall>): mixed) | RecordScope<AgentToolCall>  $scope
     * @return AgentToolCallResolver<LengthAwarePaginator<int, AgentToolCall>> & PaginatorResolver<AgentToolCall>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentToolCallResolver&PaginatorResolver {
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
     * A resolver of AgentToolCall records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AgentToolCall>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<AgentToolCall>
     */
    public static function modelClass(): string
    {
        return AgentToolCall::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AgentToolCall::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AgentToolCall::class);
    }

    /**
     * @param  Closure(JournalBuilder<AgentToolCall>): AgentToolCall  $read
     * @return AgentToolCallResolver<AgentToolCall>&RecordResolver<AgentToolCall>
     */
    protected static function makeRecord(Closure $read): AgentToolCallResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AgentToolCallResolver<AgentToolCall>
             *
             * @implements RecordResolver<AgentToolCall>
             */
            class extends AgentToolCallResolver implements RecordResolver
            {
                final public function resolve(): AgentToolCall
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentToolCall>): Option<AgentToolCall>  $read
     * @return AgentToolCallResolver<Option<AgentToolCall>>&OptionResolver<AgentToolCall>
     */
    protected static function makeOption(Closure $read): AgentToolCallResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentToolCallResolver<Option<AgentToolCall>>
             *
             * @implements OptionResolver<AgentToolCall>
             */
            class extends AgentToolCallResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentToolCall>): Collection<int, AgentToolCall>  $read
     * @return AgentToolCallResolver<Collection<int, AgentToolCall>>&CollectionResolver<AgentToolCall>
     */
    protected static function makeCollection(Closure $read): AgentToolCallResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentToolCallResolver<Collection<int, AgentToolCall>>
             *
             * @implements CollectionResolver<AgentToolCall>
             */
            class extends AgentToolCallResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentToolCall>): LengthAwarePaginator<int, AgentToolCall>  $read
     * @return AgentToolCallResolver<LengthAwarePaginator<int, AgentToolCall>>&PaginatorResolver<AgentToolCall>
     */
    protected static function makePaginator(Closure $read): AgentToolCallResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentToolCallResolver<LengthAwarePaginator<int, AgentToolCall>>
             *
             * @implements PaginatorResolver<AgentToolCall>
             */
            class extends AgentToolCallResolver implements PaginatorResolver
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
        $query = $this->readQuery(AgentToolCall::query());

        return $this->readFrom($query);
    }
}
