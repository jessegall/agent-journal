<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Generated;

use App\Profiles\Models\ProfileDraftEdit;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\ProfileDraftEditResolver;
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
 * The standard makers of ProfileDraftEditResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<ProfileDraftEdit>
 *
 * @phpstan-type ProfileDraftEditRecordResult ProfileDraftEditResolver<ProfileDraftEdit>&RecordResolver<ProfileDraftEdit>
 * @phpstan-type ProfileDraftEditOptionResult ProfileDraftEditResolver<Option<ProfileDraftEdit>>&OptionResolver<ProfileDraftEdit>
 * @phpstan-type ProfileDraftEditCollectionResult ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>>&CollectionResolver<ProfileDraftEdit>
 * @phpstan-type ProfileDraftEditPaginatorResult ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>>&PaginatorResolver<ProfileDraftEdit>
 */
trait ProfileDraftEditResolverMakers
{
    /**
     * @use ResolvesRecords<ProfileDraftEdit, ProfileDraftEditRecordResult, ProfileDraftEditOptionResult, ProfileDraftEditCollectionResult, ProfileDraftEditPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>
     */
    protected static function scopeOneById(string $id): ProfileDraftEditResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>
     */
    protected static function scopeOptionalById(string $id): ProfileDraftEditResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>
     */
    protected static function scopeManyById(string ...$ids): ProfileDraftEditResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ProfileDraftEditResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileDraftEditResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileDraftEditResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileDraftEditResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileDraftEditResolver&PaginatorResolver {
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
     * A resolver of ProfileDraftEdit records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<ProfileDraftEdit>
     */
    public static function modelClass(): string
    {
        return ProfileDraftEdit::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(ProfileDraftEdit::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(ProfileDraftEdit::class);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): ProfileDraftEdit  $read
     * @return ProfileDraftEditResolver<ProfileDraftEdit>&RecordResolver<ProfileDraftEdit>
     */
    protected static function makeRecord(Closure $read): ProfileDraftEditResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ProfileDraftEditResolver<ProfileDraftEdit>
             *
             * @implements RecordResolver<ProfileDraftEdit>
             */
            class extends ProfileDraftEditResolver implements RecordResolver
            {
                final public function resolve(): ProfileDraftEdit
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): Option<ProfileDraftEdit>  $read
     * @return ProfileDraftEditResolver<Option<ProfileDraftEdit>>&OptionResolver<ProfileDraftEdit>
     */
    protected static function makeOption(Closure $read): ProfileDraftEditResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ProfileDraftEditResolver<Option<ProfileDraftEdit>>
             *
             * @implements OptionResolver<ProfileDraftEdit>
             */
            class extends ProfileDraftEditResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): Collection<int, ProfileDraftEdit>  $read
     * @return ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>>&CollectionResolver<ProfileDraftEdit>
     */
    protected static function makeCollection(Closure $read): ProfileDraftEditResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>>
             *
             * @implements CollectionResolver<ProfileDraftEdit>
             */
            class extends ProfileDraftEditResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): LengthAwarePaginator<int, ProfileDraftEdit>  $read
     * @return ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>>&PaginatorResolver<ProfileDraftEdit>
     */
    protected static function makePaginator(Closure $read): ProfileDraftEditResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>>
             *
             * @implements PaginatorResolver<ProfileDraftEdit>
             */
            class extends ProfileDraftEditResolver implements PaginatorResolver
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
        $query = $this->readQuery(ProfileDraftEdit::query());

        return $this->readFrom($query);
    }
}
