<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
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
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The user records the signed-in user may read, which is only their own: every method reads within that.
 * AuthenticatedUserResolver extends it for the signed-in user.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @phpstan-type UserRecordResult UserResolver<User>&RecordResolver<User>
 * @phpstan-type UserOptionResult UserResolver<Option<User>>&OptionResolver<User>
 * @phpstan-type UserCollectionResult UserResolver<Collection<int, User>>&CollectionResolver<User>
 * @phpstan-type UserPaginatorResult UserResolver<LengthAwarePaginator<int, User>>&PaginatorResolver<User>
 *
 * @implements ResolvesRecordsContract<User>
 */
abstract class UserResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResolvesRecords<User, UserRecordResult, UserOptionResult, UserCollectionResult, UserPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return UserResolver<User> & RecordResolver<User>
     */
    public static function oneById(string $id): UserResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * @return UserResolver<Option<User>> & OptionResolver<User>
     */
    public static function optionalById(string $id): UserResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * @return UserResolver<Collection<int, User>> & CollectionResolver<User>
     */
    public static function manyById(string ...$ids): UserResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(array_values($ids)));
    }

    /**
     * @return UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>
     */
    public static function pageById(RecordPage $page, string ...$ids): UserResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, array_values($ids)));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<User> & RecordResolver<User>
     */
    public static function oneInScope(callable|RecordScope $scope): UserResolver&RecordResolver
    {
        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<Option<User>> & OptionResolver<User>
     */
    public static function optionalInScope(callable|RecordScope $scope): UserResolver&OptionResolver
    {
        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<Collection<int, User>> & CollectionResolver<User>
     */
    public static function manyInScope(callable|RecordScope $scope): UserResolver&CollectionResolver
    {
        return self::makeCollection(self::manyInScopeReader($scope));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>
     */
    public static function pageInScope(RecordPage $page, callable|RecordScope $scope): UserResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageInScopeReader($page, $scope));
    }

    /**
     * The read is given the users the signed-in user may read, and the signed-in user.
     *
     * @param  Closure(JournalBuilder<User>, User|null): T  $read
     */
    protected function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<User>
     */
    public static function modelClass(): string
    {
        return User::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(User::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(User::class);
    }

    /**
     * @param  Closure(JournalBuilder<User>): User  $read
     * @return UserResolver<User>&RecordResolver<User>
     */
    protected static function makeRecord(Closure $read): UserResolver&RecordResolver
    {
        return new
            /**
             * @extends UserResolver<User>
             *
             * @implements RecordResolver<User>
             */
            class($read) extends UserResolver implements RecordResolver
            {
                final public function resolve(): User
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<User>, User|null): Option<User>  $read
     * @return UserResolver<Option<User>>&OptionResolver<User>
     */
    protected static function makeOption(Closure $read): UserResolver&OptionResolver
    {
        return new
            /**
             * @extends UserResolver<Option<User>>
             *
             * @implements OptionResolver<User>
             */
            class($read) extends UserResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<User>): Collection<int, User>  $read
     * @return UserResolver<Collection<int, User>>&CollectionResolver<User>
     */
    protected static function makeCollection(Closure $read): UserResolver&CollectionResolver
    {
        return new
            /**
             * @extends UserResolver<Collection<int, User>>
             *
             * @implements CollectionResolver<User>
             */
            class($read) extends UserResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<User>): LengthAwarePaginator<int, User>  $read
     * @return UserResolver<LengthAwarePaginator<int, User>>&PaginatorResolver<User>
     */
    protected static function makePaginator(Closure $read): UserResolver&PaginatorResolver
    {
        return new
            /**
             * @extends UserResolver<LengthAwarePaginator<int, User>>
             *
             * @implements PaginatorResolver<User>
             */
            class($read) extends UserResolver implements PaginatorResolver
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
    private function readVisible(Guard $guard): mixed
    {
        $signedIn = $guard->user();

        if (! $signedIn instanceof User) {
            return ($this->read)(User::query()->whereKey([]), null);
        }

        return ($this->read)(User::query()->whereKey($signedIn->id), $signedIn);
    }
}
