<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers\Generated;

use App\Projects\Exceptions\ModelMissing;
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
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of MemoryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Memory>
 *
 * @phpstan-type MemoryRecordResult MemoryResolver<Memory>&RecordResolver<Memory>
 * @phpstan-type MemoryOptionResult MemoryResolver<Option<Memory>>&OptionResolver<Memory>
 * @phpstan-type MemoryCollectionResult MemoryResolver<Collection<int, Memory>>&CollectionResolver<Memory>
 * @phpstan-type MemoryPaginatorResult MemoryResolver<LengthAwarePaginator<int, Memory>>&PaginatorResolver<Memory>
 */
trait MemoryResolverMakers
{
    /**
     * @use ResolvesRecords<Memory, MemoryRecordResult, MemoryOptionResult, MemoryCollectionResult, MemoryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return MemoryResolver<Memory> & RecordResolver<Memory>
     */
    protected static function scopeOneById(string $id): MemoryResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return MemoryResolver<Option<Memory>> & OptionResolver<Memory>
     */
    protected static function scopeOptionalById(string $id): MemoryResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>
     */
    protected static function scopeManyById(string ...$ids): MemoryResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): MemoryResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<Memory> & RecordResolver<Memory>
     */
    public static function oneInScope(callable|RecordScope $scope): MemoryResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<Option<Memory>> & OptionResolver<Memory>
     */
    public static function optionalInScope(callable|RecordScope $scope): MemoryResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>
     */
    public static function manyInScope(callable|RecordScope $scope): MemoryResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): MemoryResolver&PaginatorResolver {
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
     * The read is given the Memory records the caller may read.
     *
     * @param  Closure(JournalBuilder<Memory>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<Memory>
     */
    public static function modelClass(): string
    {
        return Memory::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Memory::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Memory::class);
    }

    /**
     * @param  Closure(JournalBuilder<Memory>): Memory  $read
     * @return MemoryResolver<Memory>&RecordResolver<Memory>
     */
    protected static function makeRecord(Closure $read): MemoryResolver&RecordResolver
    {
        return new
            /**
             * @extends MemoryResolver<Memory>
             *
             * @implements RecordResolver<Memory>
             */
            class($read) extends MemoryResolver implements RecordResolver
            {
                final public function resolve(): Memory
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Memory>): Option<Memory>  $read
     * @return MemoryResolver<Option<Memory>>&OptionResolver<Memory>
     */
    protected static function makeOption(Closure $read): MemoryResolver&OptionResolver
    {
        return new
            /**
             * @extends MemoryResolver<Option<Memory>>
             *
             * @implements OptionResolver<Memory>
             */
            class($read) extends MemoryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Memory>): Collection<int, Memory>  $read
     * @return MemoryResolver<Collection<int, Memory>>&CollectionResolver<Memory>
     */
    protected static function makeCollection(Closure $read): MemoryResolver&CollectionResolver
    {
        return new
            /**
             * @extends MemoryResolver<Collection<int, Memory>>
             *
             * @implements CollectionResolver<Memory>
             */
            class($read) extends MemoryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Memory>): LengthAwarePaginator<int, Memory>  $read
     * @return MemoryResolver<LengthAwarePaginator<int, Memory>>&PaginatorResolver<Memory>
     */
    protected static function makePaginator(Closure $read): MemoryResolver&PaginatorResolver
    {
        return new
            /**
             * @extends MemoryResolver<LengthAwarePaginator<int, Memory>>
             *
             * @implements PaginatorResolver<Memory>
             */
            class($read) extends MemoryResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(Memory::query());

        return ($this->read)($query);
    }
}
