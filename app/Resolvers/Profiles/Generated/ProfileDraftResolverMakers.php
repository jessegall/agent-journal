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
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>
     */
    protected static function scopeOptionalById(string $id): ProfileDraftResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>
     */
    protected static function scopeManyById(string ...$ids): ProfileDraftResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileDraftResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<ProfileDraft> & RecordResolver<ProfileDraft>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileDraftResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<Option<ProfileDraft>> & OptionResolver<ProfileDraft>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileDraftResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>> & CollectionResolver<ProfileDraft>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileDraftResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraft>): mixed) | RecordScope<ProfileDraft>  $scope
     * @return ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>> & PaginatorResolver<ProfileDraft>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileDraftResolver&PaginatorResolver {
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
     * A resolver of ProfileDraft records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProfileDraft>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends ProfileDraftResolver<ProfileDraft>
             *
             * @implements RecordResolver<ProfileDraft>
             */
            class extends ProfileDraftResolver implements RecordResolver
            {
                final public function resolve(): ProfileDraft
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraft>): Option<ProfileDraft>  $read
     * @return ProfileDraftResolver<Option<ProfileDraft>>&OptionResolver<ProfileDraft>
     */
    protected static function makeOption(Closure $read): ProfileDraftResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProfileDraftResolver<Option<ProfileDraft>>
             *
             * @implements OptionResolver<ProfileDraft>
             */
            class extends ProfileDraftResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraft>): Collection<int, ProfileDraft>  $read
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>>&CollectionResolver<ProfileDraft>
     */
    protected static function makeCollection(Closure $read): ProfileDraftResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProfileDraftResolver<Collection<int, ProfileDraft>>
             *
             * @implements CollectionResolver<ProfileDraft>
             */
            class extends ProfileDraftResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraft>): LengthAwarePaginator<int, ProfileDraft>  $read
     * @return ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>>&PaginatorResolver<ProfileDraft>
     */
    protected static function makePaginator(Closure $read): ProfileDraftResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProfileDraftResolver<LengthAwarePaginator<int, ProfileDraft>>
             *
             * @implements PaginatorResolver<ProfileDraft>
             */
            class extends ProfileDraftResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProfileDraft::query());

        return $this->readFrom($query);
    }
}
