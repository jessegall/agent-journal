<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\ProfileRun;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\ProfileRunResolver;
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
 * The standard makers of ProfileRunResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProfileRun>
 *
 * @phpstan-type ProfileRunRecordResult ProfileRunResolver<ProfileRun>&RecordResolver<ProfileRun>
 * @phpstan-type ProfileRunOptionResult ProfileRunResolver<Option<ProfileRun>>&OptionResolver<ProfileRun>
 * @phpstan-type ProfileRunCollectionResult ProfileRunResolver<Collection<int, ProfileRun>>&CollectionResolver<ProfileRun>
 * @phpstan-type ProfileRunPaginatorResult ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>>&PaginatorResolver<ProfileRun>
 */
trait ProfileRunResolverMakers
{
    /**
     * @use ResolvesRecords<ProfileRun, ProfileRunRecordResult, ProfileRunOptionResult, ProfileRunCollectionResult, ProfileRunPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileRunResolver<ProfileRun> & RecordResolver<ProfileRun>
     */
    protected static function scopeOneById(string $id): ProfileRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileRunResolver<Option<ProfileRun>> & OptionResolver<ProfileRun>
     */
    protected static function scopeOptionalById(string $id): ProfileRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileRunResolver<Collection<int, ProfileRun>> & CollectionResolver<ProfileRun>
     */
    protected static function scopeManyById(string ...$ids): ProfileRunResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>> & PaginatorResolver<ProfileRun>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileRunResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRun>): mixed) | RecordScope<ProfileRun>  $scope
     * @return ProfileRunResolver<ProfileRun> & RecordResolver<ProfileRun>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileRunResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRun>): mixed) | RecordScope<ProfileRun>  $scope
     * @return ProfileRunResolver<Option<ProfileRun>> & OptionResolver<ProfileRun>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileRunResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRun>): mixed) | RecordScope<ProfileRun>  $scope
     * @return ProfileRunResolver<Collection<int, ProfileRun>> & CollectionResolver<ProfileRun>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileRunResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileRun>): mixed) | RecordScope<ProfileRun>  $scope
     * @return ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>> & PaginatorResolver<ProfileRun>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileRunResolver&PaginatorResolver {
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
     * A resolver of ProfileRun records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProfileRun>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProfileRun>
     */
    public static function modelClass(): string
    {
        return ProfileRun::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProfileRun::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProfileRun::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRun>): ProfileRun  $read
     * @return ProfileRunResolver<ProfileRun>&RecordResolver<ProfileRun>
     */
    protected static function makeRecord(Closure $read): ProfileRunResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProfileRunResolver<ProfileRun>
             *
             * @implements RecordResolver<ProfileRun>
             */
            class extends ProfileRunResolver implements RecordResolver
            {
                final public function resolve(): ProfileRun
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRun>): Option<ProfileRun>  $read
     * @return ProfileRunResolver<Option<ProfileRun>>&OptionResolver<ProfileRun>
     */
    protected static function makeOption(Closure $read): ProfileRunResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProfileRunResolver<Option<ProfileRun>>
             *
             * @implements OptionResolver<ProfileRun>
             */
            class extends ProfileRunResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRun>): Collection<int, ProfileRun>  $read
     * @return ProfileRunResolver<Collection<int, ProfileRun>>&CollectionResolver<ProfileRun>
     */
    protected static function makeCollection(Closure $read): ProfileRunResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProfileRunResolver<Collection<int, ProfileRun>>
             *
             * @implements CollectionResolver<ProfileRun>
             */
            class extends ProfileRunResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileRun>): LengthAwarePaginator<int, ProfileRun>  $read
     * @return ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>>&PaginatorResolver<ProfileRun>
     */
    protected static function makePaginator(Closure $read): ProfileRunResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProfileRunResolver<LengthAwarePaginator<int, ProfileRun>>
             *
             * @implements PaginatorResolver<ProfileRun>
             */
            class extends ProfileRunResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProfileRun::query());

        return $this->readFrom($query);
    }
}
