<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\ProfileSkillResolver;
use App\Skills\Models\ProfileSkill;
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
 * The standard makers of ProfileSkillResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProfileSkill>
 *
 * @phpstan-type ProfileSkillRecordResult ProfileSkillResolver<ProfileSkill>&RecordResolver<ProfileSkill>
 * @phpstan-type ProfileSkillOptionResult ProfileSkillResolver<Option<ProfileSkill>>&OptionResolver<ProfileSkill>
 * @phpstan-type ProfileSkillCollectionResult ProfileSkillResolver<Collection<int, ProfileSkill>>&CollectionResolver<ProfileSkill>
 * @phpstan-type ProfileSkillPaginatorResult ProfileSkillResolver<LengthAwarePaginator<int, ProfileSkill>>&PaginatorResolver<ProfileSkill>
 */
trait ProfileSkillResolverMakers
{
    /**
     * @use ResolvesRecords<ProfileSkill, ProfileSkillRecordResult, ProfileSkillOptionResult, ProfileSkillCollectionResult, ProfileSkillPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileSkillResolver<ProfileSkill> & RecordResolver<ProfileSkill>
     */
    protected static function scopeOneById(string $id): ProfileSkillResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileSkillResolver<Option<ProfileSkill>> & OptionResolver<ProfileSkill>
     */
    protected static function scopeOptionalById(string $id): ProfileSkillResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return ProfileSkillResolver<Collection<int, ProfileSkill>> & CollectionResolver<ProfileSkill>
     */
    protected static function scopeManyById(string ...$ids): ProfileSkillResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProfileSkillResolver<LengthAwarePaginator<int, ProfileSkill>> & PaginatorResolver<ProfileSkill>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileSkillResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileSkill>): mixed) | RecordScope<ProfileSkill>  $scope
     * @return ProfileSkillResolver<ProfileSkill> & RecordResolver<ProfileSkill>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileSkillResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileSkill>): mixed) | RecordScope<ProfileSkill>  $scope
     * @return ProfileSkillResolver<Option<ProfileSkill>> & OptionResolver<ProfileSkill>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileSkillResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileSkill>): mixed) | RecordScope<ProfileSkill>  $scope
     * @return ProfileSkillResolver<Collection<int, ProfileSkill>> & CollectionResolver<ProfileSkill>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileSkillResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileSkill>): mixed) | RecordScope<ProfileSkill>  $scope
     * @return ProfileSkillResolver<LengthAwarePaginator<int, ProfileSkill>> & PaginatorResolver<ProfileSkill>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileSkillResolver&PaginatorResolver {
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
     * The read is given the ProfileSkill records the caller may read.
     *
     * @param  Closure(JournalBuilder<ProfileSkill>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<ProfileSkill>
     */
    public static function modelClass(): string
    {
        return ProfileSkill::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProfileSkill::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProfileSkill::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileSkill>): ProfileSkill  $read
     * @return ProfileSkillResolver<ProfileSkill>&RecordResolver<ProfileSkill>
     */
    protected static function makeRecord(Closure $read): ProfileSkillResolver&RecordResolver
    {
        return new
            /**
             * @extends ProfileSkillResolver<ProfileSkill>
             *
             * @implements RecordResolver<ProfileSkill>
             */
            class($read) extends ProfileSkillResolver implements RecordResolver
            {
                final public function resolve(): ProfileSkill
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileSkill>): Option<ProfileSkill>  $read
     * @return ProfileSkillResolver<Option<ProfileSkill>>&OptionResolver<ProfileSkill>
     */
    protected static function makeOption(Closure $read): ProfileSkillResolver&OptionResolver
    {
        return new
            /**
             * @extends ProfileSkillResolver<Option<ProfileSkill>>
             *
             * @implements OptionResolver<ProfileSkill>
             */
            class($read) extends ProfileSkillResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileSkill>): Collection<int, ProfileSkill>  $read
     * @return ProfileSkillResolver<Collection<int, ProfileSkill>>&CollectionResolver<ProfileSkill>
     */
    protected static function makeCollection(Closure $read): ProfileSkillResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProfileSkillResolver<Collection<int, ProfileSkill>>
             *
             * @implements CollectionResolver<ProfileSkill>
             */
            class($read) extends ProfileSkillResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileSkill>): LengthAwarePaginator<int, ProfileSkill>  $read
     * @return ProfileSkillResolver<LengthAwarePaginator<int, ProfileSkill>>&PaginatorResolver<ProfileSkill>
     */
    protected static function makePaginator(Closure $read): ProfileSkillResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProfileSkillResolver<LengthAwarePaginator<int, ProfileSkill>>
             *
             * @implements PaginatorResolver<ProfileSkill>
             */
            class($read) extends ProfileSkillResolver implements PaginatorResolver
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
        $query = $this->queryAsAsked(ProfileSkill::query());

        return ($this->read)($query);
    }
}
