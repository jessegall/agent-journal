<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\ProfileDraft;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\ProfileDraftResolver;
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
 * The standard makers of ProfileDraftResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProfileDraft>
 *
 * @phpstan-type ProfileDraftRecordResult ProfileDraftResolver<ProfileDraft>&RecordResolver<ProfileDraft>
 * @phpstan-type ProfileDraftOptionResult ProfileDraftResolver<Option<ProfileDraft>>&OptionResolver<ProfileDraft>
 * @phpstan-type ProfileDraftCollectionResult ProfileDraftResolver<Collection<int, ProfileDraft>>&CollectionResolver<ProfileDraft>
 * @phpstan-type ProfileDraftPaginatorResult ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>>&PaginatorResolver<ProfileDraft>
 */
trait ProfileDraftResolverMakers
{
    /**
     * @use ResolvesRecords<ProfileDraft, ProfileDraftRecordResult, ProfileDraftOptionResult, ProfileDraftCollectionResult, ProfileDraftPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft>
     */
    protected static function scopeOneById(string $id): ProfileDraftResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>
     */
    protected static function scopeOptionalById(string $id): ProfileDraftResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>
     */
    protected static function scopeManyById(string ...$ids): ProfileDraftResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileDraftResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileDraftResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileDraftResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileDraftResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileDraftResolver&PaginatorResolver {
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
     * The read is given the ProfileDraft records the caller may read.
     *
     * @param  Closure(JournalBuilder<ProfileDraft>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<ProfileDraft>
     */
    public static function modelClass(): string
    {
        return ProfileDraft::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProfileDraft::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProfileDraft::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraft>): ProfileDraft  $read
     * @return ProfileDraftResolver<ProfileDraft>&RecordResolver<ProfileDraft>
     */
    protected static function makeRecord(Closure $read): ProfileDraftResolver&RecordResolver
    {
        return new
            /**
             * @extends ProfileDraftResolver<ProfileDraft>
             *
             * @implements RecordResolver<ProfileDraft>
             */
            class($read) extends ProfileDraftResolver implements RecordResolver
            {
                final public function resolve(): ProfileDraft
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraft>): Option<ProfileDraft>  $read
     * @return ProfileDraftResolver<Option<ProfileDraft>>&OptionResolver<ProfileDraft>
     */
    protected static function makeOption(Closure $read): ProfileDraftResolver&OptionResolver
    {
        return new
            /**
             * @extends ProfileDraftResolver<Option<ProfileDraft>>
             *
             * @implements OptionResolver<ProfileDraft>
             */
            class($read) extends ProfileDraftResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraft>): Collection<int, ProfileDraft>  $read
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>>&CollectionResolver<ProfileDraft>
     */
    protected static function makeCollection(Closure $read): ProfileDraftResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProfileDraftResolver<Collection<int, ProfileDraft>>
             *
             * @implements CollectionResolver<ProfileDraft>
             */
            class($read) extends ProfileDraftResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraft>): LengthAwarePaginator<int, ProfileDraft>  $read
     * @return ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>>&PaginatorResolver<ProfileDraft>
     */
    protected static function makePaginator(Closure $read): ProfileDraftResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>>
             *
             * @implements PaginatorResolver<ProfileDraft>
             */
            class($read) extends ProfileDraftResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ProfileDraft::query());

        return ($this->read)($query);
    }
}
