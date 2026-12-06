<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Generated;

use App\Processes\Models\OutputChunk;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\OutputChunkResolver;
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
 * The standard makers of OutputChunkResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<OutputChunk>
 *
 * @phpstan-type OutputChunkRecordResult OutputChunkResolver<OutputChunk>&RecordResolver<OutputChunk>
 * @phpstan-type OutputChunkOptionResult OutputChunkResolver<Option<OutputChunk>>&OptionResolver<OutputChunk>
 * @phpstan-type OutputChunkCollectionResult OutputChunkResolver<Collection<int, OutputChunk>>&CollectionResolver<OutputChunk>
 * @phpstan-type OutputChunkPaginatorResult OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>>&PaginatorResolver<OutputChunk>
 */
trait OutputChunkResolverMakers
{
    /**
     * @use ResolvesRecords<OutputChunk, OutputChunkRecordResult, OutputChunkOptionResult, OutputChunkCollectionResult, OutputChunkPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>
     */
    protected static function scopeOneById(string $id): OutputChunkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>
     */
    protected static function scopeOptionalById(string $id): OutputChunkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return OutputChunkResolver<Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>
     */
    protected static function scopeManyById(string ...$ids): OutputChunkResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): OutputChunkResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>
     */
    public static function oneInScope(callable|RecordScope $scope): OutputChunkResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>
     */
    public static function optionalInScope(callable|RecordScope $scope): OutputChunkResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>
     */
    public static function manyInScope(callable|RecordScope $scope): OutputChunkResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): OutputChunkResolver&PaginatorResolver {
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
     * A resolver of OutputChunk records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<OutputChunk>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<OutputChunk>
     */
    public static function modelClass(): string
    {
        return OutputChunk::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(OutputChunk::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(OutputChunk::class);
    }

    /**
     * @param  Closure(JournalBuilder<OutputChunk>): OutputChunk  $read
     * @return OutputChunkResolver<OutputChunk>&RecordResolver<OutputChunk>
     */
    protected static function makeRecord(Closure $read): OutputChunkResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends OutputChunkResolver<OutputChunk>
             *
             * @implements RecordResolver<OutputChunk>
             */
            class extends OutputChunkResolver implements RecordResolver
            {
                final public function resolve(): OutputChunk
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<OutputChunk>): Option<OutputChunk>  $read
     * @return OutputChunkResolver<Option<OutputChunk>>&OptionResolver<OutputChunk>
     */
    protected static function makeOption(Closure $read): OutputChunkResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends OutputChunkResolver<Option<OutputChunk>>
             *
             * @implements OptionResolver<OutputChunk>
             */
            class extends OutputChunkResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<OutputChunk>): Collection<int, OutputChunk>  $read
     * @return OutputChunkResolver<Collection<int, OutputChunk>>&CollectionResolver<OutputChunk>
     */
    protected static function makeCollection(Closure $read): OutputChunkResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends OutputChunkResolver<Collection<int, OutputChunk>>
             *
             * @implements CollectionResolver<OutputChunk>
             */
            class extends OutputChunkResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<OutputChunk>): LengthAwarePaginator<int, OutputChunk>  $read
     * @return OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>>&PaginatorResolver<OutputChunk>
     */
    protected static function makePaginator(Closure $read): OutputChunkResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>>
             *
             * @implements PaginatorResolver<OutputChunk>
             */
            class extends OutputChunkResolver implements PaginatorResolver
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
        $query = $this->readQuery(OutputChunk::query());

        return $this->readFrom($query);
    }
}
