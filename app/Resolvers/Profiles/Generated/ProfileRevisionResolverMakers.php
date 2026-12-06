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
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>
     */
    protected static function scopeOptionalById(string $id): ProfileRevisionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>
     */
    protected static function scopeManyById(string ...$ids): ProfileRevisionResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileRevisionResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<ProfileRevision> & RecordResolver<ProfileRevision>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileRevisionResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<Option<ProfileRevision>> & OptionResolver<ProfileRevision>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileRevisionResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<Collection<int, ProfileRevision>> & CollectionResolver<ProfileRevision>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileRevisionResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRevision>): mixed) | RecordScope<ProfileRevision>  $scope
     * @return ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>> & PaginatorResolver<ProfileRevision>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileRevisionResolver&PaginatorResolver {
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
     * A resolver of ProfileRevision records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProfileRevision>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends ProfileRevisionResolver<ProfileRevision>
             *
             * @implements RecordResolver<ProfileRevision>
             */
            class extends ProfileRevisionResolver implements RecordResolver
            {
                final public function resolve(): ProfileRevision
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevision>): Option<ProfileRevision>  $read
     * @return ProfileRevisionResolver<Option<ProfileRevision>>&OptionResolver<ProfileRevision>
     */
    protected static function makeOption(Closure $read): ProfileRevisionResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProfileRevisionResolver<Option<ProfileRevision>>
             *
             * @implements OptionResolver<ProfileRevision>
             */
            class extends ProfileRevisionResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevision>): Collection<int, ProfileRevision>  $read
     * @return ProfileRevisionResolver<Collection<int, ProfileRevision>>&CollectionResolver<ProfileRevision>
     */
    protected static function makeCollection(Closure $read): ProfileRevisionResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProfileRevisionResolver<Collection<int, ProfileRevision>>
             *
             * @implements CollectionResolver<ProfileRevision>
             */
            class extends ProfileRevisionResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRevision>): LengthAwarePaginator<int, ProfileRevision>  $read
     * @return ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>>&PaginatorResolver<ProfileRevision>
     */
    protected static function makePaginator(Closure $read): ProfileRevisionResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProfileRevisionResolver<LengthAwarePaginator<int, ProfileRevision>>
             *
             * @implements PaginatorResolver<ProfileRevision>
             */
            class extends ProfileRevisionResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProfileRevision::query());

        return $this->readFrom($query);
    }
}
