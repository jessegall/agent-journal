<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Scopes\NewestSessionReadsScope;
use App\Skills\Models\SkillReadEntry;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use App\Support\Resolver\Resolver;
use Closure;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillReadEntry records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @phpstan-type SkillReadEntryRecordResult SkillReadEntryResolver<SkillReadEntry>&RecordResolver<SkillReadEntry>
 * @phpstan-type SkillReadEntryOptionResult SkillReadEntryResolver<Option<SkillReadEntry>>&OptionResolver<SkillReadEntry>
 * @phpstan-type SkillReadEntryCollectionResult SkillReadEntryResolver<Collection<int, SkillReadEntry>>&CollectionResolver<SkillReadEntry>
 * @phpstan-type SkillReadEntryPaginatorResult SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>>&PaginatorResolver<SkillReadEntry>
 *
 * @implements ResolvesRecordsContract<SkillReadEntry>
 */
abstract class SkillReadEntryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResolvesRecords<SkillReadEntry, SkillReadEntryRecordResult, SkillReadEntryOptionResult, SkillReadEntryCollectionResult, SkillReadEntryPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return SkillReadEntryResolver<SkillReadEntry> & RecordResolver<SkillReadEntry>
     */
    public static function oneById(string $id): SkillReadEntryResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return SkillReadEntryResolver<Option<SkillReadEntry>> & OptionResolver<SkillReadEntry>
     */
    public static function optionalById(string $id): SkillReadEntryResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry>
     */
    public static function manyById(string ...$ids): SkillReadEntryResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(array_values($ids)));
    }

    /**
     * @return SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>> & PaginatorResolver<SkillReadEntry>
     */
    public static function pageById(RecordPage $page, string ...$ids): SkillReadEntryResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, array_values($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<SkillReadEntry> & RecordResolver<SkillReadEntry>
     */
    public static function oneInScope(callable|RecordScope $scope): SkillReadEntryResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<Option<SkillReadEntry>> & OptionResolver<SkillReadEntry>
     */
    public static function optionalInScope(callable|RecordScope $scope): SkillReadEntryResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry>
     */
    public static function manyInScope(callable|RecordScope $scope): SkillReadEntryResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<SkillReadEntry>): mixed) | RecordScope<SkillReadEntry>  $scope
     * @return SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>> & PaginatorResolver<SkillReadEntry>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): SkillReadEntryResolver&PaginatorResolver {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
    }

    /**
     * A session's newest skill reads, newest first, up to a number of them.
     *
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry>
     */
    public static function newestOfSession(string $sessionId, int $mostReads): SkillReadEntryResolver&CollectionResolver
    {
        return self::withScope(new NewestSessionReadsScope($sessionId, $mostReads))->many();
    }

    /**
     * The read is given the SkillReadEntry records the caller may read.
     *
     * @param  Closure(JournalBuilder<SkillReadEntry>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends SkillReadEntryResolver<SkillReadEntry>
             *
             * @implements RecordResolver<SkillReadEntry>
             */
            class($read) extends SkillReadEntryResolver implements RecordResolver
            {
                final public function resolve(): SkillReadEntry
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillReadEntry>): Option<SkillReadEntry>  $read
     * @return SkillReadEntryResolver<Option<SkillReadEntry>>&OptionResolver<SkillReadEntry>
     */
    protected static function makeOption(Closure $read): SkillReadEntryResolver&OptionResolver
    {
        return new
            /**
             * @extends SkillReadEntryResolver<Option<SkillReadEntry>>
             *
             * @implements OptionResolver<SkillReadEntry>
             */
            class($read) extends SkillReadEntryResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillReadEntry>): Collection<int, SkillReadEntry>  $read
     * @return SkillReadEntryResolver<Collection<int, SkillReadEntry>>&CollectionResolver<SkillReadEntry>
     */
    protected static function makeCollection(Closure $read): SkillReadEntryResolver&CollectionResolver
    {
        return new
            /**
             * @extends SkillReadEntryResolver<Collection<int, SkillReadEntry>>
             *
             * @implements CollectionResolver<SkillReadEntry>
             */
            class($read) extends SkillReadEntryResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillReadEntry>): LengthAwarePaginator<int, SkillReadEntry>  $read
     * @return SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>>&PaginatorResolver<SkillReadEntry>
     */
    protected static function makePaginator(Closure $read): SkillReadEntryResolver&PaginatorResolver
    {
        return new
            /**
             * @extends SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>>
             *
             * @implements PaginatorResolver<SkillReadEntry>
             */
            class($read) extends SkillReadEntryResolver implements PaginatorResolver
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
        return ($this->read)(SkillReadEntry::query());
    }
}
