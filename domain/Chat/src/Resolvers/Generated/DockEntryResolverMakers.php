<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Generated;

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
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\DockEntryResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of DockEntryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<DockEntry>
 *
 * @phpstan-type DockEntryRecordResult DockEntryResolver<DockEntry>&RecordResolver<DockEntry>
 * @phpstan-type DockEntryOptionResult DockEntryResolver<Option<DockEntry>>&OptionResolver<DockEntry>
 * @phpstan-type DockEntryCollectionResult DockEntryResolver<Collection<int, DockEntry>>&CollectionResolver<DockEntry>
 * @phpstan-type DockEntryPaginatorResult DockEntryResolver<LengthAwarePaginator<int, DockEntry>>&PaginatorResolver<DockEntry>
 */
trait DockEntryResolverMakers
{
    /**
     * @use ResolvesRecords<DockEntry, DockEntryRecordResult, DockEntryOptionResult, DockEntryCollectionResult, DockEntryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return DockEntryResolver<DockEntry> & RecordResolver<DockEntry>
     */
    protected static function scopeOneById(string $id): DockEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>
     */
    protected static function scopeOptionalById(string $id): DockEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>
     */
    protected static function scopeManyById(string ...$ids): DockEntryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): DockEntryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<DockEntry>): mixed) | RecordScope<DockEntry>  $scope
     * @return DockEntryResolver<DockEntry> & RecordResolver<DockEntry>
     */
    public static function oneInScope(callable|RecordScope $scope): DockEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DockEntry>): mixed) | RecordScope<DockEntry>  $scope
     * @return DockEntryResolver<Option<DockEntry>> & OptionResolver<DockEntry>
     */
    public static function optionalInScope(callable|RecordScope $scope): DockEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DockEntry>): mixed) | RecordScope<DockEntry>  $scope
     * @return DockEntryResolver<Collection<int, DockEntry>> & CollectionResolver<DockEntry>
     */
    public static function manyInScope(callable|RecordScope $scope): DockEntryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<DockEntry>): mixed) | RecordScope<DockEntry>  $scope
     * @return DockEntryResolver<LengthAwarePaginator<int, DockEntry>> & PaginatorResolver<DockEntry>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): DockEntryResolver&PaginatorResolver {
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
     * A resolver of DockEntry records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<DockEntry>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<DockEntry>
     */
    public static function modelClass(): string
    {
        return DockEntry::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(DockEntry::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(DockEntry::class);
    }

    /**
     * @param  Closure(JournalBuilder<DockEntry>): DockEntry  $read
     * @return DockEntryResolver<DockEntry>&RecordResolver<DockEntry>
     */
    protected static function makeRecord(Closure $read): DockEntryResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends DockEntryResolver<DockEntry>
             *
             * @implements RecordResolver<DockEntry>
             */
            class extends DockEntryResolver implements RecordResolver
            {
                final public function resolve(): DockEntry
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DockEntry>): Option<DockEntry>  $read
     * @return DockEntryResolver<Option<DockEntry>>&OptionResolver<DockEntry>
     */
    protected static function makeOption(Closure $read): DockEntryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends DockEntryResolver<Option<DockEntry>>
             *
             * @implements OptionResolver<DockEntry>
             */
            class extends DockEntryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DockEntry>): Collection<int, DockEntry>  $read
     * @return DockEntryResolver<Collection<int, DockEntry>>&CollectionResolver<DockEntry>
     */
    protected static function makeCollection(Closure $read): DockEntryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends DockEntryResolver<Collection<int, DockEntry>>
             *
             * @implements CollectionResolver<DockEntry>
             */
            class extends DockEntryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<DockEntry>): LengthAwarePaginator<int, DockEntry>  $read
     * @return DockEntryResolver<LengthAwarePaginator<int, DockEntry>>&PaginatorResolver<DockEntry>
     */
    protected static function makePaginator(Closure $read): DockEntryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends DockEntryResolver<LengthAwarePaginator<int, DockEntry>>
             *
             * @implements PaginatorResolver<DockEntry>
             */
            class extends DockEntryResolver implements PaginatorResolver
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
        $query = $this->readQuery(DockEntry::query());

        return $this->readFrom($query);
    }
}
