<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Records\Models\SettingsRecord;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\SettingsRecordResolver;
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
 * The standard makers of SettingsRecordResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<SettingsRecord>
 *
 * @phpstan-type SettingsRecordRecordResult SettingsRecordResolver<SettingsRecord>&RecordResolver<SettingsRecord>
 * @phpstan-type SettingsRecordOptionResult SettingsRecordResolver<Option<SettingsRecord>>&OptionResolver<SettingsRecord>
 * @phpstan-type SettingsRecordCollectionResult SettingsRecordResolver<Collection<int, SettingsRecord>>&CollectionResolver<SettingsRecord>
 * @phpstan-type SettingsRecordPaginatorResult SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>>&PaginatorResolver<SettingsRecord>
 */
trait SettingsRecordResolverMakers
{
    /**
     * @use ResolvesRecords<SettingsRecord, SettingsRecordRecordResult, SettingsRecordOptionResult, SettingsRecordCollectionResult, SettingsRecordPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord>
     */
    protected static function scopeOneById(string $id): SettingsRecordResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>
     */
    protected static function scopeOptionalById(string $id): SettingsRecordResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>
     */
    protected static function scopeManyById(string ...$ids): SettingsRecordResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SettingsRecordResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord>
     */
    public static function oneInScope(callable|RecordScope $scope): SettingsRecordResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>
     */
    public static function optionalInScope(callable|RecordScope $scope): SettingsRecordResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>
     */
    public static function manyInScope(callable|RecordScope $scope): SettingsRecordResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SettingsRecordResolver&PaginatorResolver {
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
     * A resolver of SettingsRecord records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<SettingsRecord>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<SettingsRecord>
     */
    public static function modelClass(): string
    {
        return SettingsRecord::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SettingsRecord::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SettingsRecord::class);
    }

    /**
     * @param  Closure(JournalBuilder<SettingsRecord>): SettingsRecord  $read
     * @return SettingsRecordResolver<SettingsRecord>&RecordResolver<SettingsRecord>
     */
    protected static function makeRecord(Closure $read): SettingsRecordResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends SettingsRecordResolver<SettingsRecord>
             *
             * @implements RecordResolver<SettingsRecord>
             */
            class extends SettingsRecordResolver implements RecordResolver
            {
                final public function resolve(): SettingsRecord
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SettingsRecord>): Option<SettingsRecord>  $read
     * @return SettingsRecordResolver<Option<SettingsRecord>>&OptionResolver<SettingsRecord>
     */
    protected static function makeOption(Closure $read): SettingsRecordResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends SettingsRecordResolver<Option<SettingsRecord>>
             *
             * @implements OptionResolver<SettingsRecord>
             */
            class extends SettingsRecordResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SettingsRecord>): Collection<int, SettingsRecord>  $read
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>>&CollectionResolver<SettingsRecord>
     */
    protected static function makeCollection(Closure $read): SettingsRecordResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends SettingsRecordResolver<Collection<int, SettingsRecord>>
             *
             * @implements CollectionResolver<SettingsRecord>
             */
            class extends SettingsRecordResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<SettingsRecord>): LengthAwarePaginator<int, SettingsRecord>  $read
     * @return SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>>&PaginatorResolver<SettingsRecord>
     */
    protected static function makePaginator(Closure $read): SettingsRecordResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>>
             *
             * @implements PaginatorResolver<SettingsRecord>
             */
            class extends SettingsRecordResolver implements PaginatorResolver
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
        $query = $this->readQuery(SettingsRecord::query());

        return $this->readFrom($query);
    }
}
