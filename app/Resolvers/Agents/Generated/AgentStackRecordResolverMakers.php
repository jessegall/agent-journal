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
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>
     */
    protected static function scopeOptionalById(string $id): AgentStackRecordResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>
     */
    protected static function scopeManyById(string ...$ids): AgentStackRecordResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): AgentStackRecordResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>
     */
    public static function oneInScope(callable|RecordScope $scope): AgentStackRecordResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>
     */
    public static function optionalInScope(callable|RecordScope $scope): AgentStackRecordResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>
     */
    public static function manyInScope(callable|RecordScope $scope): AgentStackRecordResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<AgentStackRecord>): mixed) | RecordScope<AgentStackRecord>  $scope
     * @return AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): AgentStackRecordResolver&PaginatorResolver {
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
     * A resolver of AgentStackRecord records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<AgentStackRecord>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends AgentStackRecordResolver<AgentStackRecord>
             *
             * @implements RecordResolver<AgentStackRecord>
             */
            class extends AgentStackRecordResolver implements RecordResolver
            {
                final public function resolve(): AgentStackRecord
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStackRecord>): Option<AgentStackRecord>  $read
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>&OptionResolver<AgentStackRecord>
     */
    protected static function makeOption(Closure $read): AgentStackRecordResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends AgentStackRecordResolver<Option<AgentStackRecord>>
             *
             * @implements OptionResolver<AgentStackRecord>
             */
            class extends AgentStackRecordResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStackRecord>): Collection<int, AgentStackRecord>  $read
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>>&CollectionResolver<AgentStackRecord>
     */
    protected static function makeCollection(Closure $read): AgentStackRecordResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends AgentStackRecordResolver<Collection<int, AgentStackRecord>>
             *
             * @implements CollectionResolver<AgentStackRecord>
             */
            class extends AgentStackRecordResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<AgentStackRecord>): LengthAwarePaginator<int, AgentStackRecord>  $read
     * @return AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>>&PaginatorResolver<AgentStackRecord>
     */
    protected static function makePaginator(Closure $read): AgentStackRecordResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>>
             *
             * @implements PaginatorResolver<AgentStackRecord>
             */
            class extends AgentStackRecordResolver implements PaginatorResolver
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
        $query = $this->readQuery(AgentStackRecord::query());

        return $this->readFrom($query);
    }
}
