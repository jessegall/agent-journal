<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\ProfileRevision;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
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
 * The standard makers of ProfileRevisionResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProfileRevision>
 *
 * @phpstan-type ProfileRevisionRecordResult ProfileRevisionResolver<ProfileRevision>&RecordResolver<ProfileRevision>
 * @phpstan-type ProfileRevisionOptionResult ProfileRevisionResolver<Option<ProfileRevision>>&OptionResolver<ProfileRevision>
 * @phpstan-type ProfileRevisionCollectionResult ProfileRevisionResolver<Collection<int, ProfileRevision>>&CollectionResolver<ProfileRevision>
 * @phpstan-type ProfileRevisionPaginatorResult ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>>&PaginatorResolver<ProfileRevision>
 */
trait ProfileRevisionResolverMakers
{
    /**
     * @use ResolvesRecords<ProfileRevision, ProfileRevisionRecordResult, ProfileRevisionOptionResult, ProfileRevisionCollectionResult, ProfileRevisionPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision>
     */
    protected static function scopeOneById(string $id): ProfileRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>
     */
    protected static function scopeOptionalById(string $id): ProfileRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>
     */
    protected static function scopeManyById(string ...$ids): ProfileRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileRevisionResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileRevisionResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileRevisionResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileRevisionResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileRevisionResolver&PaginatorResolver {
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
     * The read is given the ProfileRevision records the caller may read.
     *
     * @param  Closure(JournalBuilder<ProfileRevision>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<ProfileRevision>
     */
    public static function modelClass(): string
    {
        return ProfileRevision::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProfileRevision::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProfileRevision::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevision>): ProfileRevision  $read
     * @return ProfileRevisionResolver<ProfileRevision>&RecordResolver<ProfileRevision>
     */
    protected static function makeRecord(Closure $read): ProfileRevisionResolver&RecordResolver
    {
        return new
            /**
             * @extends ProfileRevisionResolver<ProfileRevision>
             *
             * @implements RecordResolver<ProfileRevision>
             */
            class($read) extends ProfileRevisionResolver implements RecordResolver
            {
                final public function resolve(): ProfileRevision
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevision>): Option<ProfileRevision>  $read
     * @return ProfileRevisionResolver<Option<ProfileRevision>>&OptionResolver<ProfileRevision>
     */
    protected static function makeOption(Closure $read): ProfileRevisionResolver&OptionResolver
    {
        return new
            /**
             * @extends ProfileRevisionResolver<Option<ProfileRevision>>
             *
             * @implements OptionResolver<ProfileRevision>
             */
            class($read) extends ProfileRevisionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevision>): Collection<int, ProfileRevision>  $read
     * @return ProfileRevisionResolver<Collection<int, ProfileRevision>>&CollectionResolver<ProfileRevision>
     */
    protected static function makeCollection(Closure $read): ProfileRevisionResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProfileRevisionResolver<Collection<int, ProfileRevision>>
             *
             * @implements CollectionResolver<ProfileRevision>
             */
            class($read) extends ProfileRevisionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevision>): LengthAwarePaginator<int, ProfileRevision>  $read
     * @return ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>>&PaginatorResolver<ProfileRevision>
     */
    protected static function makePaginator(Closure $read): ProfileRevisionResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>>
             *
             * @implements PaginatorResolver<ProfileRevision>
             */
            class($read) extends ProfileRevisionResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ProfileRevision::query());

        return ($this->read)($query);
    }
}
