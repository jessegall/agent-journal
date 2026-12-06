<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\SkillReadEntryResolver;
use App\Skills\Models\SkillReadEntry;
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
 * The standard makers of SkillReadEntryResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SkillReadEntry>
 *
 * @phpstan-type SkillReadEntryRecordResult SkillReadEntryResolver<SkillReadEntry>&RecordResolver<SkillReadEntry>
 * @phpstan-type SkillReadEntryOptionResult SkillReadEntryResolver<Option<SkillReadEntry>>&OptionResolver<SkillReadEntry>
 * @phpstan-type SkillReadEntryCollectionResult SkillReadEntryResolver<Collection<int, SkillReadEntry>>&CollectionResolver<SkillReadEntry>
 * @phpstan-type SkillReadEntryPaginatorResult SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>>&PaginatorResolver<SkillReadEntry>
 */
trait SkillReadEntryResolverMakers
{
    /**
     * @use ResolvesRecords<SkillReadEntry, SkillReadEntryRecordResult, SkillReadEntryOptionResult, SkillReadEntryCollectionResult, SkillReadEntryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SkillReadEntryResolver<SkillReadEntry> & RecordResolver<SkillReadEntry>
     */
    protected static function scopeOneById(string $id): SkillReadEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillReadEntryResolver<Option<SkillReadEntry>> & OptionResolver<SkillReadEntry>
     */
    protected static function scopeOptionalById(string $id): SkillReadEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry>
     */
    protected static function scopeManyById(string ...$ids): SkillReadEntryResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>> & PaginatorResolver<SkillReadEntry>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SkillReadEntryResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<SkillReadEntry> & RecordResolver<SkillReadEntry>
     */
    public static function oneInScope(callable|RecordScope $scope): SkillReadEntryResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<Option<SkillReadEntry>> & OptionResolver<SkillReadEntry>
     */
    public static function optionalInScope(callable|RecordScope $scope): SkillReadEntryResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry>
     */
    public static function manyInScope(callable|RecordScope $scope): SkillReadEntryResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>> & PaginatorResolver<SkillReadEntry>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SkillReadEntryResolver&PaginatorResolver {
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
     * A resolver of SkillReadEntry records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SkillReadEntry>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SkillReadEntry>
     */
    public static function modelClass(): string
    {
        return SkillReadEntry::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SkillReadEntry::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SkillReadEntry::class);
    }

    /**
     * @param  Closure(JournalBuilder<SkillReadEntry>): SkillReadEntry  $read
     * @return SkillReadEntryResolver<SkillReadEntry>&RecordResolver<SkillReadEntry>
     */
    protected static function makeRecord(Closure $read): SkillReadEntryResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SkillReadEntryResolver<SkillReadEntry>
             *
             * @implements RecordResolver<SkillReadEntry>
             */
            class extends SkillReadEntryResolver implements RecordResolver
            {
                final public function resolve(): SkillReadEntry
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillReadEntry>): Option<SkillReadEntry>  $read
     * @return SkillReadEntryResolver<Option<SkillReadEntry>>&OptionResolver<SkillReadEntry>
     */
    protected static function makeOption(Closure $read): SkillReadEntryResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SkillReadEntryResolver<Option<SkillReadEntry>>
             *
             * @implements OptionResolver<SkillReadEntry>
             */
            class extends SkillReadEntryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillReadEntry>): Collection<int, SkillReadEntry>  $read
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>>&CollectionResolver<SkillReadEntry>
     */
    protected static function makeCollection(Closure $read): SkillReadEntryResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SkillReadEntryResolver<Collection<int, SkillReadEntry>>
             *
             * @implements CollectionResolver<SkillReadEntry>
             */
            class extends SkillReadEntryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SkillReadEntry>): LengthAwarePaginator<int, SkillReadEntry>  $read
     * @return SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>>&PaginatorResolver<SkillReadEntry>
     */
    protected static function makePaginator(Closure $read): SkillReadEntryResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>>
             *
             * @implements PaginatorResolver<SkillReadEntry>
             */
            class extends SkillReadEntryResolver implements PaginatorResolver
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
        $query = $this->readQuery(SkillReadEntry::query());

        return $this->readFrom($query);
    }
}
