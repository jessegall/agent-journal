<?php

declare(strict_types=1);

namespace App\Resolvers\Access\Generated;

use App\Access\Models\User;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Access\UserResolver;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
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
 * The standard makers of UserResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<User>
 *
 * @phpstan-type UserRecordResult UserResolver<User>&RecordResolver<User>
 * @phpstan-type UserOptionResult UserResolver<Option<User>>&OptionResolver<User>
 * @phpstan-type UserCollectionResult UserResolver<Collection<int, User>>&CollectionResolver<User>
 * @phpstan-type UserPaginatorResult UserResolver<LengthAwarePaginator<int, User>>&PaginatorResolver<User>
 */
trait UserResolverMakers
{
    /**
     * @use ResolvesRecords<User, UserRecordResult, UserOptionResult, UserCollectionResult, UserPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return UserResolver<User> & RecordResolver<User>
     */
    protected static function scopeOneById(string $id): UserResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader(strtolower($id)));
    }

    /**
     * @return UserResolver<Option<User>> & OptionResolver<User>
     */
    protected static function scopeOptionalById(string $id): UserResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader(strtolower($id)));
    }

    /**
     * @return UserResolver<Collection<int, User>> & CollectionResolver<User>
     */
    protected static function scopeManyById(string ...$ids): UserResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(self::keysOf($ids)));
    }

    /**
     * @return UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): UserResolver&PaginatorResolver
    {
        return self::makePaginator(self::pageByIdReader($page, self::keysOf($ids)));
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
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): UserResolver&PaginatorResolver {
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
     * The read is given the User records the caller may read.
     *
     * @param  Closure(JournalBuilder<User>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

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
     * @param  Closure(JournalBuilder<User>): Option<User>  $read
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
    private function readVisible(): mixed
    {
        $query = $this->queryAsAsked(User::query());

        return ($this->read)($query);
    }
}
