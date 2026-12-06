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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>
     */
    protected static function scopeOptionalById(string $id): OutputChunkResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return OutputChunkResolver<Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>
     */
    protected static function scopeManyById(string ...$ids): OutputChunkResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): OutputChunkResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<OutputChunk> & RecordResolver<OutputChunk>
     */
    public static function oneInScope(callable|RecordScope $scope): OutputChunkResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<Option<OutputChunk>> & OptionResolver<OutputChunk>
     */
    public static function optionalInScope(callable|RecordScope $scope): OutputChunkResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<Collection<int, OutputChunk>> & CollectionResolver<OutputChunk>
     */
    public static function manyInScope(callable|RecordScope $scope): OutputChunkResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<OutputChunk>): mixed) | RecordScope<OutputChunk>  $scope
     * @return OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>> & PaginatorResolver<OutputChunk>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): OutputChunkResolver&PaginatorResolver {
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
     * The read is given the OutputChunk records the caller may read.
     *
     * @param  Closure(JournalBuilder<OutputChunk>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends OutputChunkResolver<OutputChunk>
             *
             * @implements RecordResolver<OutputChunk>
             */
            class($read) extends OutputChunkResolver implements RecordResolver
            {
                final public function resolve(): OutputChunk
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<OutputChunk>): Option<OutputChunk>  $read
     * @return OutputChunkResolver<Option<OutputChunk>>&OptionResolver<OutputChunk>
     */
    protected static function makeOption(Closure $read): OutputChunkResolver&OptionResolver
    {
        return new
            /**
             * @extends OutputChunkResolver<Option<OutputChunk>>
             *
             * @implements OptionResolver<OutputChunk>
             */
            class($read) extends OutputChunkResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<OutputChunk>): Collection<int, OutputChunk>  $read
     * @return OutputChunkResolver<Collection<int, OutputChunk>>&CollectionResolver<OutputChunk>
     */
    protected static function makeCollection(Closure $read): OutputChunkResolver&CollectionResolver
    {
        return new
            /**
             * @extends OutputChunkResolver<Collection<int, OutputChunk>>
             *
             * @implements CollectionResolver<OutputChunk>
             */
            class($read) extends OutputChunkResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<OutputChunk>): LengthAwarePaginator<int, OutputChunk>  $read
     * @return OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>>&PaginatorResolver<OutputChunk>
     */
    protected static function makePaginator(Closure $read): OutputChunkResolver&PaginatorResolver
    {
        return new
            /**
             * @extends OutputChunkResolver<LengthAwarePaginator<int, OutputChunk>>
             *
             * @implements PaginatorResolver<OutputChunk>
             */
            class($read) extends OutputChunkResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(OutputChunk::query());

        return ($this->read)($query);
    }
}
