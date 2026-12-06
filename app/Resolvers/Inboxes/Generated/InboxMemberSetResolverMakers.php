<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Generated;

use App\Inboxes\Models\InboxMemberSet;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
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
 * The standard makers of InboxMemberSetResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<InboxMemberSet>
 *
 * @phpstan-type InboxMemberSetRecordResult InboxMemberSetResolver<InboxMemberSet>&RecordResolver<InboxMemberSet>
 * @phpstan-type InboxMemberSetOptionResult InboxMemberSetResolver<Option<InboxMemberSet>>&OptionResolver<InboxMemberSet>
 * @phpstan-type InboxMemberSetCollectionResult InboxMemberSetResolver<Collection<int, InboxMemberSet>>&CollectionResolver<InboxMemberSet>
 * @phpstan-type InboxMemberSetPaginatorResult InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>>&PaginatorResolver<InboxMemberSet>
 */
trait InboxMemberSetResolverMakers
{
    /**
     * @use ResolvesRecords<InboxMemberSet, InboxMemberSetRecordResult, InboxMemberSetOptionResult, InboxMemberSetCollectionResult, InboxMemberSetPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return InboxMemberSetResolver<InboxMemberSet> & RecordResolver<InboxMemberSet>
     */
    protected static function scopeOneById(string $id): InboxMemberSetResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return InboxMemberSetResolver<Option<InboxMemberSet>> & OptionResolver<InboxMemberSet>
     */
    protected static function scopeOptionalById(string $id): InboxMemberSetResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return InboxMemberSetResolver<Collection<int, InboxMemberSet>> & CollectionResolver<InboxMemberSet>
     */
    protected static function scopeManyById(string ...$ids): InboxMemberSetResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> & PaginatorResolver<InboxMemberSet>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): InboxMemberSetResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMemberSet>): mixed) | RecordScope<InboxMemberSet>  $scope
     * @return InboxMemberSetResolver<InboxMemberSet> & RecordResolver<InboxMemberSet>
     */
    public static function oneInScope(callable|RecordScope $scope): InboxMemberSetResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMemberSet>): mixed) | RecordScope<InboxMemberSet>  $scope
     * @return InboxMemberSetResolver<Option<InboxMemberSet>> & OptionResolver<InboxMemberSet>
     */
    public static function optionalInScope(callable|RecordScope $scope): InboxMemberSetResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMemberSet>): mixed) | RecordScope<InboxMemberSet>  $scope
     * @return InboxMemberSetResolver<Collection<int, InboxMemberSet>> & CollectionResolver<InboxMemberSet>
     */
    public static function manyInScope(callable|RecordScope $scope): InboxMemberSetResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<InboxMemberSet>): mixed) | RecordScope<InboxMemberSet>  $scope
     * @return InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>> & PaginatorResolver<InboxMemberSet>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): InboxMemberSetResolver&PaginatorResolver {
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
     * The read is given the InboxMemberSet records the caller may read.
     *
     * @param  Closure(JournalBuilder<InboxMemberSet>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<InboxMemberSet>
     */
    public static function modelClass(): string
    {
        return InboxMemberSet::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(InboxMemberSet::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(InboxMemberSet::class);
    }

    /**
     * @param  Closure(JournalBuilder<InboxMemberSet>): InboxMemberSet  $read
     * @return InboxMemberSetResolver<InboxMemberSet>&RecordResolver<InboxMemberSet>
     */
    protected static function makeRecord(Closure $read): InboxMemberSetResolver&RecordResolver
    {
        return new
            /**
             * @extends InboxMemberSetResolver<InboxMemberSet>
             *
             * @implements RecordResolver<InboxMemberSet>
             */
            class($read) extends InboxMemberSetResolver implements RecordResolver
            {
                final public function resolve(): InboxMemberSet
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<InboxMemberSet>): Option<InboxMemberSet>  $read
     * @return InboxMemberSetResolver<Option<InboxMemberSet>>&OptionResolver<InboxMemberSet>
     */
    protected static function makeOption(Closure $read): InboxMemberSetResolver&OptionResolver
    {
        return new
            /**
             * @extends InboxMemberSetResolver<Option<InboxMemberSet>>
             *
             * @implements OptionResolver<InboxMemberSet>
             */
            class($read) extends InboxMemberSetResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<InboxMemberSet>): Collection<int, InboxMemberSet>  $read
     * @return InboxMemberSetResolver<Collection<int, InboxMemberSet>>&CollectionResolver<InboxMemberSet>
     */
    protected static function makeCollection(Closure $read): InboxMemberSetResolver&CollectionResolver
    {
        return new
            /**
             * @extends InboxMemberSetResolver<Collection<int, InboxMemberSet>>
             *
             * @implements CollectionResolver<InboxMemberSet>
             */
            class($read) extends InboxMemberSetResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<InboxMemberSet>): LengthAwarePaginator<int, InboxMemberSet>  $read
     * @return InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>>&PaginatorResolver<InboxMemberSet>
     */
    protected static function makePaginator(Closure $read): InboxMemberSetResolver&PaginatorResolver
    {
        return new
            /**
             * @extends InboxMemberSetResolver<LengthAwarePaginator<int, InboxMemberSet>>
             *
             * @implements PaginatorResolver<InboxMemberSet>
             */
            class($read) extends InboxMemberSetResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(InboxMemberSet::query());

        return ($this->read)($query);
    }
}
