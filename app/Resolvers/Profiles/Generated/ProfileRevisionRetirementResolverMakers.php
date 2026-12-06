<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\ProfileRevisionRetirement;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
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
 * The standard makers of ProfileRevisionRetirementResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProfileRevisionRetirement>
 *
 * @phpstan-type ProfileRevisionRetirementRecordResult ProfileRevisionRetirementResolver<ProfileRevisionRetirement>&RecordResolver<ProfileRevisionRetirement>
 * @phpstan-type ProfileRevisionRetirementOptionResult ProfileRevisionRetirementResolver<Option<ProfileRevisionRetirement>>&OptionResolver<ProfileRevisionRetirement>
 * @phpstan-type ProfileRevisionRetirementCollectionResult ProfileRevisionRetirementResolver<Collection<int, ProfileRevisionRetirement>>&CollectionResolver<ProfileRevisionRetirement>
 * @phpstan-type ProfileRevisionRetirementPaginatorResult ProfileRevisionRetirementResolver<LengthAwarePaginator<int, ProfileRevisionRetirement>>&PaginatorResolver<ProfileRevisionRetirement>
 */
trait ProfileRevisionRetirementResolverMakers
{
    /**
     * @use ResolvesRecords<ProfileRevisionRetirement, ProfileRevisionRetirementRecordResult, ProfileRevisionRetirementOptionResult, ProfileRevisionRetirementCollectionResult, ProfileRevisionRetirementPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileRevisionRetirementResolver<ProfileRevisionRetirement> & RecordResolver<ProfileRevisionRetirement>
     */
    protected static function scopeOneById(string $id): ProfileRevisionRetirementResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return ProfileRevisionRetirementResolver<Option<ProfileRevisionRetirement>> & OptionResolver<ProfileRevisionRetirement>
     */
    protected static function scopeOptionalById(string $id): ProfileRevisionRetirementResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return ProfileRevisionRetirementResolver<Collection<int, ProfileRevisionRetirement>> & CollectionResolver<ProfileRevisionRetirement>
     */
    protected static function scopeManyById(string ...$ids): ProfileRevisionRetirementResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return ProfileRevisionRetirementResolver<LengthAwarePaginator<int, ProfileRevisionRetirement>> & PaginatorResolver<ProfileRevisionRetirement>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileRevisionRetirementResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevisionRetirement>): mixed) | RecordScope<ProfileRevisionRetirement>  $scope
     * @return ProfileRevisionRetirementResolver<ProfileRevisionRetirement> & RecordResolver<ProfileRevisionRetirement>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileRevisionRetirementResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevisionRetirement>): mixed) | RecordScope<ProfileRevisionRetirement>  $scope
     * @return ProfileRevisionRetirementResolver<Option<ProfileRevisionRetirement>> & OptionResolver<ProfileRevisionRetirement>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileRevisionRetirementResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevisionRetirement>): mixed) | RecordScope<ProfileRevisionRetirement>  $scope
     * @return ProfileRevisionRetirementResolver<Collection<int, ProfileRevisionRetirement>> & CollectionResolver<ProfileRevisionRetirement>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileRevisionRetirementResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevisionRetirement>): mixed) | RecordScope<ProfileRevisionRetirement>  $scope
     * @return ProfileRevisionRetirementResolver<LengthAwarePaginator<int, ProfileRevisionRetirement>> & PaginatorResolver<ProfileRevisionRetirement>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileRevisionRetirementResolver&PaginatorResolver {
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
     * A resolver of ProfileRevisionRetirement records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProfileRevisionRetirement>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProfileRevisionRetirement>
     */
    public static function modelClass(): string
    {
        return ProfileRevisionRetirement::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProfileRevisionRetirement::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProfileRevisionRetirement::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevisionRetirement>): ProfileRevisionRetirement  $read
     * @return ProfileRevisionRetirementResolver<ProfileRevisionRetirement>&RecordResolver<ProfileRevisionRetirement>
     */
    protected static function makeRecord(Closure $read): ProfileRevisionRetirementResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProfileRevisionRetirementResolver<ProfileRevisionRetirement>
             *
             * @implements RecordResolver<ProfileRevisionRetirement>
             */
            class extends ProfileRevisionRetirementResolver implements RecordResolver
            {
                final public function resolve(): ProfileRevisionRetirement
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevisionRetirement>): Option<ProfileRevisionRetirement>  $read
     * @return ProfileRevisionRetirementResolver<Option<ProfileRevisionRetirement>>&OptionResolver<ProfileRevisionRetirement>
     */
    protected static function makeOption(Closure $read): ProfileRevisionRetirementResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProfileRevisionRetirementResolver<Option<ProfileRevisionRetirement>>
             *
             * @implements OptionResolver<ProfileRevisionRetirement>
             */
            class extends ProfileRevisionRetirementResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevisionRetirement>): Collection<int, ProfileRevisionRetirement>  $read
     * @return ProfileRevisionRetirementResolver<Collection<int, ProfileRevisionRetirement>>&CollectionResolver<ProfileRevisionRetirement>
     */
    protected static function makeCollection(Closure $read): ProfileRevisionRetirementResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProfileRevisionRetirementResolver<Collection<int, ProfileRevisionRetirement>>
             *
             * @implements CollectionResolver<ProfileRevisionRetirement>
             */
            class extends ProfileRevisionRetirementResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevisionRetirement>): LengthAwarePaginator<int, ProfileRevisionRetirement>  $read
     * @return ProfileRevisionRetirementResolver<LengthAwarePaginator<int, ProfileRevisionRetirement>>&PaginatorResolver<ProfileRevisionRetirement>
     */
    protected static function makePaginator(Closure $read): ProfileRevisionRetirementResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProfileRevisionRetirementResolver<LengthAwarePaginator<int, ProfileRevisionRetirement>>
             *
             * @implements PaginatorResolver<ProfileRevisionRetirement>
             */
            class extends ProfileRevisionRetirementResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProfileRevisionRetirement::query());

        return $this->readFrom($query);
    }
}
