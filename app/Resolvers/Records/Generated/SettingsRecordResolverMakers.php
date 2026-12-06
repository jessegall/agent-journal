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
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>
     */
    protected static function scopeOptionalById(string $id): SettingsRecordResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>
     */
    protected static function scopeManyById(string ...$ids): SettingsRecordResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): SettingsRecordResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord>
     */
    public static function oneInScope(callable|RecordScope $scope): SettingsRecordResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>
     */
    public static function optionalInScope(callable|RecordScope $scope): SettingsRecordResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>
     */
    public static function manyInScope(callable|RecordScope $scope): SettingsRecordResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SettingsRecord>): mixed) | RecordScope<SettingsRecord>  $scope
     * @return SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SettingsRecordResolver&PaginatorResolver {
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
     * The read is given the SettingsRecord records the caller may read.
     *
     * @param  Closure(JournalBuilder<SettingsRecord>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends SettingsRecordResolver<SettingsRecord>
             *
             * @implements RecordResolver<SettingsRecord>
             */
            class($read) extends SettingsRecordResolver implements RecordResolver
            {
                final public function resolve(): SettingsRecord
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SettingsRecord>): Option<SettingsRecord>  $read
     * @return SettingsRecordResolver<Option<SettingsRecord>>&OptionResolver<SettingsRecord>
     */
    protected static function makeOption(Closure $read): SettingsRecordResolver&OptionResolver
    {
        return new
            /**
             * @extends SettingsRecordResolver<Option<SettingsRecord>>
             *
             * @implements OptionResolver<SettingsRecord>
             */
            class($read) extends SettingsRecordResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SettingsRecord>): Collection<int, SettingsRecord>  $read
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>>&CollectionResolver<SettingsRecord>
     */
    protected static function makeCollection(Closure $read): SettingsRecordResolver&CollectionResolver
    {
        return new
            /**
             * @extends SettingsRecordResolver<Collection<int, SettingsRecord>>
             *
             * @implements CollectionResolver<SettingsRecord>
             */
            class($read) extends SettingsRecordResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SettingsRecord>): LengthAwarePaginator<int, SettingsRecord>  $read
     * @return SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>>&PaginatorResolver<SettingsRecord>
     */
    protected static function makePaginator(Closure $read): SettingsRecordResolver&PaginatorResolver
    {
        return new
            /**
             * @extends SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>>
             *
             * @implements PaginatorResolver<SettingsRecord>
             */
            class($read) extends SettingsRecordResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(SettingsRecord::query());

        return ($this->read)($query);
    }
}
