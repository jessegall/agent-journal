<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\AgentRestart;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentRestartResolver;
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
 * The standard makers of AgentRestartResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AgentRestart>
 *
 * @phpstan-type AgentRestartRecordResult AgentRestartResolver<AgentRestart>&RecordResolver<AgentRestart>
 * @phpstan-type AgentRestartOptionResult AgentRestartResolver<Option<AgentRestart>>&OptionResolver<AgentRestart>
 * @phpstan-type AgentRestartCollectionResult AgentRestartResolver<Collection<int, AgentRestart>>&CollectionResolver<AgentRestart>
 * @phpstan-type AgentRestartPaginatorResult AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>>&PaginatorResolver<AgentRestart>
 */
trait AgentRestartResolverMakers
{
    /**
     * @use ResolvesRecords<AgentRestart, AgentRestartRecordResult, AgentRestartOptionResult, AgentRestartCollectionResult, AgentRestartPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart>
     */
    protected static function scopeOneById(string $id): AgentRestartResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart>
     */
    protected static function scopeOptionalById(string $id): AgentRestartResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart>
     */
    protected static function scopeManyById(string ...$ids): AgentRestartResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentRestartResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRestart>): mixed) | RecordScope<AgentRestart>  $scope
     * @return AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentRestartResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRestart>): mixed) | RecordScope<AgentRestart>  $scope
     * @return AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentRestartResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRestart>): mixed) | RecordScope<AgentRestart>  $scope
     * @return AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentRestartResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentRestart>): mixed) | RecordScope<AgentRestart>  $scope
     * @return AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentRestartResolver&PaginatorResolver {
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
     * A resolver of AgentRestart records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AgentRestart>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<AgentRestart>
     */
    public static function modelClass(): string
    {
        return AgentRestart::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AgentRestart::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AgentRestart::class);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRestart>): AgentRestart  $read
     * @return AgentRestartResolver<AgentRestart>&RecordResolver<AgentRestart>
     */
    protected static function makeRecord(Closure $read): AgentRestartResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AgentRestartResolver<AgentRestart>
             *
             * @implements RecordResolver<AgentRestart>
             */
            class extends AgentRestartResolver implements RecordResolver
            {
                final public function resolve(): AgentRestart
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRestart>): Option<AgentRestart>  $read
     * @return AgentRestartResolver<Option<AgentRestart>>&OptionResolver<AgentRestart>
     */
    protected static function makeOption(Closure $read): AgentRestartResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentRestartResolver<Option<AgentRestart>>
             *
             * @implements OptionResolver<AgentRestart>
             */
            class extends AgentRestartResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRestart>): Collection<int, AgentRestart>  $read
     * @return AgentRestartResolver<Collection<int, AgentRestart>>&CollectionResolver<AgentRestart>
     */
    protected static function makeCollection(Closure $read): AgentRestartResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentRestartResolver<Collection<int, AgentRestart>>
             *
             * @implements CollectionResolver<AgentRestart>
             */
            class extends AgentRestartResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentRestart>): LengthAwarePaginator<int, AgentRestart>  $read
     * @return AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>>&PaginatorResolver<AgentRestart>
     */
    protected static function makePaginator(Closure $read): AgentRestartResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>>
             *
             * @implements PaginatorResolver<AgentRestart>
             */
            class extends AgentRestartResolver implements PaginatorResolver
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
        $query = $this->readQuery(AgentRestart::query());

        return $this->readFrom($query);
    }
}
