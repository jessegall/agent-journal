<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Generated;

use App\Agents\Models\AgentStartChoice;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentStartChoiceResolver;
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
 * The standard makers of AgentStartChoiceResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<AgentStartChoice>
 *
 * @phpstan-type AgentStartChoiceRecordResult AgentStartChoiceResolver<AgentStartChoice>&RecordResolver<AgentStartChoice>
 * @phpstan-type AgentStartChoiceOptionResult AgentStartChoiceResolver<Option<AgentStartChoice>>&OptionResolver<AgentStartChoice>
 * @phpstan-type AgentStartChoiceCollectionResult AgentStartChoiceResolver<Collection<int, AgentStartChoice>>&CollectionResolver<AgentStartChoice>
 * @phpstan-type AgentStartChoicePaginatorResult AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>>&PaginatorResolver<AgentStartChoice>
 */
trait AgentStartChoiceResolverMakers
{
    /**
     * @use ResolvesRecords<AgentStartChoice, AgentStartChoiceRecordResult, AgentStartChoiceOptionResult, AgentStartChoiceCollectionResult, AgentStartChoicePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return AgentStartChoiceResolver<AgentStartChoice> & RecordResolver<AgentStartChoice>
     */
    protected static function scopeOneById(string $id): AgentStartChoiceResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentStartChoiceResolver<Option<AgentStartChoice>> & OptionResolver<AgentStartChoice>
     */
    protected static function scopeOptionalById(string $id): AgentStartChoiceResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentStartChoiceResolver<Collection<int, AgentStartChoice>> & CollectionResolver<AgentStartChoice>
     */
    protected static function scopeManyById(string ...$ids): AgentStartChoiceResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>> & PaginatorResolver<AgentStartChoice>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentStartChoiceResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStartChoice>): mixed) | RecordScope<AgentStartChoice>  $scope
     * @return AgentStartChoiceResolver<AgentStartChoice> & RecordResolver<AgentStartChoice>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentStartChoiceResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStartChoice>): mixed) | RecordScope<AgentStartChoice>  $scope
     * @return AgentStartChoiceResolver<Option<AgentStartChoice>> & OptionResolver<AgentStartChoice>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentStartChoiceResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStartChoice>): mixed) | RecordScope<AgentStartChoice>  $scope
     * @return AgentStartChoiceResolver<Collection<int, AgentStartChoice>> & CollectionResolver<AgentStartChoice>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentStartChoiceResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStartChoice>): mixed) | RecordScope<AgentStartChoice>  $scope
     * @return AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>> & PaginatorResolver<AgentStartChoice>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentStartChoiceResolver&PaginatorResolver {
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
     * A resolver of AgentStartChoice records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AgentStartChoice>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<AgentStartChoice>
     */
    public static function modelClass(): string
    {
        return AgentStartChoice::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(AgentStartChoice::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(AgentStartChoice::class);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStartChoice>): AgentStartChoice  $read
     * @return AgentStartChoiceResolver<AgentStartChoice>&RecordResolver<AgentStartChoice>
     */
    protected static function makeRecord(Closure $read): AgentStartChoiceResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends AgentStartChoiceResolver<AgentStartChoice>
             *
             * @implements RecordResolver<AgentStartChoice>
             */
            class extends AgentStartChoiceResolver implements RecordResolver
            {
                final public function resolve(): AgentStartChoice
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStartChoice>): Option<AgentStartChoice>  $read
     * @return AgentStartChoiceResolver<Option<AgentStartChoice>>&OptionResolver<AgentStartChoice>
     */
    protected static function makeOption(Closure $read): AgentStartChoiceResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentStartChoiceResolver<Option<AgentStartChoice>>
             *
             * @implements OptionResolver<AgentStartChoice>
             */
            class extends AgentStartChoiceResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStartChoice>): Collection<int, AgentStartChoice>  $read
     * @return AgentStartChoiceResolver<Collection<int, AgentStartChoice>>&CollectionResolver<AgentStartChoice>
     */
    protected static function makeCollection(Closure $read): AgentStartChoiceResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentStartChoiceResolver<Collection<int, AgentStartChoice>>
             *
             * @implements CollectionResolver<AgentStartChoice>
             */
            class extends AgentStartChoiceResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStartChoice>): LengthAwarePaginator<int, AgentStartChoice>  $read
     * @return AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>>&PaginatorResolver<AgentStartChoice>
     */
    protected static function makePaginator(Closure $read): AgentStartChoiceResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentStartChoiceResolver<LengthAwarePaginator<int, AgentStartChoice>>
             *
             * @implements PaginatorResolver<AgentStartChoice>
             */
            class extends AgentStartChoiceResolver implements PaginatorResolver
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
        $query = $this->readQuery(AgentStartChoice::query());

        return $this->readFrom($query);
    }
}
