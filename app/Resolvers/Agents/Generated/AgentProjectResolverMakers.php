<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\AgentProject;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentProjectResolver;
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
 * The standard makers of AgentProjectResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AgentProject>
 *
 * @phpstan-type AgentProjectRecordResult AgentProjectResolver<AgentProject>&RecordResolver<AgentProject>
 * @phpstan-type AgentProjectOptionResult AgentProjectResolver<Option<AgentProject>>&OptionResolver<AgentProject>
 * @phpstan-type AgentProjectCollectionResult AgentProjectResolver<Collection<int, AgentProject>>&CollectionResolver<AgentProject>
 * @phpstan-type AgentProjectPaginatorResult AgentProjectResolver<LengthAwarePaginator<int, AgentProject>>&PaginatorResolver<AgentProject>
 */
trait AgentProjectResolverMakers
{
    /**
     * @use ResolvesRecords<AgentProject, AgentProjectRecordResult, AgentProjectOptionResult, AgentProjectCollectionResult, AgentProjectPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentProjectResolver<AgentProject> & RecordResolver<AgentProject>
     */
    protected static function scopeOneById(string $id): AgentProjectResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentProjectResolver<Option<AgentProject>> & OptionResolver<AgentProject>
     */
    protected static function scopeOptionalById(string $id): AgentProjectResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentProjectResolver<Collection<int, AgentProject>> & CollectionResolver<AgentProject>
     */
    protected static function scopeManyById(string ...$ids): AgentProjectResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AgentProjectResolver<LengthAwarePaginator<int, AgentProject>> & PaginatorResolver<AgentProject>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentProjectResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<AgentProject>): mixed) | RecordScope<AgentProject>  $scope
     * @return AgentProjectResolver<AgentProject> & RecordResolver<AgentProject>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentProjectResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentProject>): mixed) | RecordScope<AgentProject>  $scope
     * @return AgentProjectResolver<Option<AgentProject>> & OptionResolver<AgentProject>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentProjectResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentProject>): mixed) | RecordScope<AgentProject>  $scope
     * @return AgentProjectResolver<Collection<int, AgentProject>> & CollectionResolver<AgentProject>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentProjectResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentProject>): mixed) | RecordScope<AgentProject>  $scope
     * @return AgentProjectResolver<LengthAwarePaginator<int, AgentProject>> & PaginatorResolver<AgentProject>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentProjectResolver&PaginatorResolver {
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
     * A resolver of AgentProject records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AgentProject>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<AgentProject>
     */
    public static function modelClass(): string
    {
        return AgentProject::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AgentProject::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AgentProject::class);
    }

    /**
     * @param  Closure(JournalBuilder<AgentProject>): AgentProject  $read
     * @return AgentProjectResolver<AgentProject>&RecordResolver<AgentProject>
     */
    protected static function makeRecord(Closure $read): AgentProjectResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AgentProjectResolver<AgentProject>
             *
             * @implements RecordResolver<AgentProject>
             */
            class extends AgentProjectResolver implements RecordResolver
            {
                final public function resolve(): AgentProject
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentProject>): Option<AgentProject>  $read
     * @return AgentProjectResolver<Option<AgentProject>>&OptionResolver<AgentProject>
     */
    protected static function makeOption(Closure $read): AgentProjectResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentProjectResolver<Option<AgentProject>>
             *
             * @implements OptionResolver<AgentProject>
             */
            class extends AgentProjectResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentProject>): Collection<int, AgentProject>  $read
     * @return AgentProjectResolver<Collection<int, AgentProject>>&CollectionResolver<AgentProject>
     */
    protected static function makeCollection(Closure $read): AgentProjectResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentProjectResolver<Collection<int, AgentProject>>
             *
             * @implements CollectionResolver<AgentProject>
             */
            class extends AgentProjectResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentProject>): LengthAwarePaginator<int, AgentProject>  $read
     * @return AgentProjectResolver<LengthAwarePaginator<int, AgentProject>>&PaginatorResolver<AgentProject>
     */
    protected static function makePaginator(Closure $read): AgentProjectResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentProjectResolver<LengthAwarePaginator<int, AgentProject>>
             *
             * @implements PaginatorResolver<AgentProject>
             */
            class extends AgentProjectResolver implements PaginatorResolver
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
        $query = $this->readQuery(AgentProject::query());

        return $this->readFrom($query);
    }
}
