<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraftEdit;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use App\Support\Resolver\Resolver;
use Closure;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileDraftEdit records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @phpstan-type ProfileDraftEditRecordResult ProfileDraftEditResolver<ProfileDraftEdit>&RecordResolver<ProfileDraftEdit>
 * @phpstan-type ProfileDraftEditOptionResult ProfileDraftEditResolver<Option<ProfileDraftEdit>>&OptionResolver<ProfileDraftEdit>
 * @phpstan-type ProfileDraftEditCollectionResult ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>>&CollectionResolver<ProfileDraftEdit>
 * @phpstan-type ProfileDraftEditPaginatorResult ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>>&PaginatorResolver<ProfileDraftEdit>
 *
 * @implements ResolvesRecordsContract<ProfileDraftEdit>
 */
abstract class ProfileDraftEditResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResolvesRecords<ProfileDraftEdit, ProfileDraftEditRecordResult, ProfileDraftEditOptionResult, ProfileDraftEditCollectionResult, ProfileDraftEditPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>
     */
    public static function oneById(string $id): ProfileDraftEditResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>
     */
    public static function optionalById(string $id): ProfileDraftEditResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>
     */
    public static function manyById(string ...$ids): ProfileDraftEditResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(array_values($ids)));
    }

    /**
     * @return ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>
     */
    public static function pageById(RecordPage $page, string ...$ids): ProfileDraftEditResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, array_values($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<ProfileDraftEdit> & RecordResolver<ProfileDraftEdit>
     */
    public static function oneInScope(callable|RecordScope $scope): ProfileDraftEditResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<Option<ProfileDraftEdit>> & OptionResolver<ProfileDraftEdit>
     */
    public static function optionalInScope(callable|RecordScope $scope): ProfileDraftEditResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>> & CollectionResolver<ProfileDraftEdit>
     */
    public static function manyInScope(callable|RecordScope $scope): ProfileDraftEditResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<ProfileDraftEdit>): mixed) | RecordScope<ProfileDraftEdit>  $scope
     * @return ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>> & PaginatorResolver<ProfileDraftEdit>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ProfileDraftEditResolver&PaginatorResolver {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
    }

    /**
     * The read is given the ProfileDraftEdit records the caller may read.
     *
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
        return new
            /**
             * @extends ProfileDraftEditResolver<ProfileDraftEdit>
             *
             * @implements RecordResolver<ProfileDraftEdit>
             */
            class($read) extends ProfileDraftEditResolver implements RecordResolver
            {
                final public function resolve(): ProfileDraftEdit
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): Option<ProfileDraftEdit>  $read
     * @return ProfileDraftEditResolver<Option<ProfileDraftEdit>>&OptionResolver<ProfileDraftEdit>
     */
    protected static function makeOption(Closure $read): ProfileDraftEditResolver&OptionResolver
    {
        return new
            /**
             * @extends ProfileDraftEditResolver<Option<ProfileDraftEdit>>
             *
             * @implements OptionResolver<ProfileDraftEdit>
             */
            class($read) extends ProfileDraftEditResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): Collection<int, ProfileDraftEdit>  $read
     * @return ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>>&CollectionResolver<ProfileDraftEdit>
     */
    protected static function makeCollection(Closure $read): ProfileDraftEditResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProfileDraftEditResolver<Collection<int, ProfileDraftEdit>>
             *
             * @implements CollectionResolver<ProfileDraftEdit>
             */
            class($read) extends ProfileDraftEditResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<ProfileDraftEdit>): LengthAwarePaginator<int, ProfileDraftEdit>  $read
     * @return ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>>&PaginatorResolver<ProfileDraftEdit>
     */
    protected static function makePaginator(Closure $read): ProfileDraftEditResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProfileDraftEditResolver<LengthAwarePaginator<int, ProfileDraftEdit>>
             *
             * @implements PaginatorResolver<ProfileDraftEdit>
             */
            class($read) extends ProfileDraftEditResolver implements PaginatorResolver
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
        return ($this->read)(ProfileDraftEdit::query());
    }
}
