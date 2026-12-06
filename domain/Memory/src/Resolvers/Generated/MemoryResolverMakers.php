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
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return MemoryResolver<Option<Memory>> & OptionResolver<Memory>
     */
    protected static function scopeOptionalById(string $id): MemoryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>
     */
    protected static function scopeManyById(string ...$ids): MemoryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): MemoryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<Memory> & RecordResolver<Memory>
     */
    public static function oneInScope(callable|RecordScope $scope): MemoryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<Option<Memory>> & OptionResolver<Memory>
     */
    public static function optionalInScope(callable|RecordScope $scope): MemoryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<Collection<int, Memory>> & CollectionResolver<Memory>
     */
    public static function manyInScope(callable|RecordScope $scope): MemoryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Memory>): mixed) | RecordScope<Memory>  $scope
     * @return MemoryResolver<LengthAwarePaginator<int, Memory>> & PaginatorResolver<Memory>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): MemoryResolver&PaginatorResolver {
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
     * A resolver of Memory records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Memory>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends MemoryResolver<Memory>
             *
             * @implements RecordResolver<Memory>
             */
            class extends MemoryResolver implements RecordResolver
            {
                final public function resolve(): Memory
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Memory>): Option<Memory>  $read
     * @return MemoryResolver<Option<Memory>>&OptionResolver<Memory>
     */
    protected static function makeOption(Closure $read): MemoryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends MemoryResolver<Option<Memory>>
             *
             * @implements OptionResolver<Memory>
             */
            class extends MemoryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Memory>): Collection<int, Memory>  $read
     * @return MemoryResolver<Collection<int, Memory>>&CollectionResolver<Memory>
     */
    protected static function makeCollection(Closure $read): MemoryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends MemoryResolver<Collection<int, Memory>>
             *
             * @implements CollectionResolver<Memory>
             */
            class extends MemoryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Memory>): LengthAwarePaginator<int, Memory>  $read
     * @return MemoryResolver<LengthAwarePaginator<int, Memory>>&PaginatorResolver<Memory>
     */
    protected static function makePaginator(Closure $read): MemoryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends MemoryResolver<LengthAwarePaginator<int, Memory>>
             *
             * @implements PaginatorResolver<Memory>
             */
            class extends MemoryResolver implements PaginatorResolver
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
        $query = $this->readQuery(Memory::query());

        return $this->readFrom($query);
    }
}
