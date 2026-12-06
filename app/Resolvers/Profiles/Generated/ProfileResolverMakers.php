<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\Profile;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\ProfileResolver;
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
 * The standard makers of ProfileResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Profile>
 *
 * @phpstan-type ProfileRecordResult ProfileResolver<Profile>&RecordResolver<Profile>
 * @phpstan-type ProfileOptionResult ProfileResolver<Option<Profile>>&OptionResolver<Profile>
 * @phpstan-type ProfileCollectionResult ProfileResolver<Collection<int, Profile>>&CollectionResolver<Profile>
 * @phpstan-type ProfilePaginatorResult ProfileResolver<LengthAwarePaginator<int, Profile>>&PaginatorResolver<Profile>
 */
trait ProfileResolverMakers
{
    /**
     * @use ResolvesRecords<Profile, ProfileRecordResult, ProfileOptionResult, ProfileCollectionResult, ProfilePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileResolver<Profile> & RecordResolver<Profile>
     */
    protected static function scopeOneById(string $id): ProfileResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileResolver<Option<Profile>> & OptionResolver<Profile>
     */
    protected static function scopeOptionalById(string $id): ProfileResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>
     */
    protected static function scopeManyById(string ...$ids): ProfileResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<Profile>): mixed) | RecordScope<Profile>  $scope
     * @return ProfileResolver<Profile> & RecordResolver<Profile>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Profile>): mixed) | RecordScope<Profile>  $scope
     * @return ProfileResolver<Option<Profile>> & OptionResolver<Profile>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Profile>): mixed) | RecordScope<Profile>  $scope
     * @return ProfileResolver<Collection<int, Profile>> & CollectionResolver<Profile>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Profile>): mixed) | RecordScope<Profile>  $scope
     * @return ProfileResolver<LengthAwarePaginator<int, Profile>> & PaginatorResolver<Profile>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileResolver&PaginatorResolver {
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
     * The read is given the Profile records the caller may read.
     *
     * @param  Closure(JournalBuilder<Profile>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<Profile>
     */
    public static function modelClass(): string
    {
        return Profile::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Profile::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Profile::class);
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): Profile  $read
     * @return ProfileResolver<Profile>&RecordResolver<Profile>
     */
    protected static function makeRecord(Closure $read): ProfileResolver&RecordResolver
    {
        return new
            /**
             * @extends ProfileResolver<Profile>
             *
             * @implements RecordResolver<Profile>
             */
            class($read) extends ProfileResolver implements RecordResolver
            {
                final public function resolve(): Profile
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): Option<Profile>  $read
     * @return ProfileResolver<Option<Profile>>&OptionResolver<Profile>
     */
    protected static function makeOption(Closure $read): ProfileResolver&OptionResolver
    {
        return new
            /**
             * @extends ProfileResolver<Option<Profile>>
             *
             * @implements OptionResolver<Profile>
             */
            class($read) extends ProfileResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): Collection<int, Profile>  $read
     * @return ProfileResolver<Collection<int, Profile>>&CollectionResolver<Profile>
     */
    protected static function makeCollection(Closure $read): ProfileResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProfileResolver<Collection<int, Profile>>
             *
             * @implements CollectionResolver<Profile>
             */
            class($read) extends ProfileResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): LengthAwarePaginator<int, Profile>  $read
     * @return ProfileResolver<LengthAwarePaginator<int, Profile>>&PaginatorResolver<Profile>
     */
    protected static function makePaginator(Closure $read): ProfileResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProfileResolver<LengthAwarePaginator<int, Profile>>
             *
             * @implements PaginatorResolver<Profile>
             */
            class($read) extends ProfileResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(Profile::query());

        return ($this->read)($query);
    }
}
