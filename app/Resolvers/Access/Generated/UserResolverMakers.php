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
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return UserResolver<Option<User>> & OptionResolver<User>
     */
    protected static function scopeOptionalById(string $id): UserResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return UserResolver<Collection<int, User>> & CollectionResolver<User>
     */
    protected static function scopeManyById(string ...$ids): UserResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): UserResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<User> & RecordResolver<User>
     */
    public static function oneInScope(callable|RecordScope $scope): UserResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<Option<User>> & OptionResolver<User>
     */
    public static function optionalInScope(callable|RecordScope $scope): UserResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<Collection<int, User>> & CollectionResolver<User>
     */
    public static function manyInScope(callable|RecordScope $scope): UserResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<User>): mixed) | RecordScope<User>  $scope
     * @return UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): UserResolver&PaginatorResolver {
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
     * A resolver of User records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<User>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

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
        $resolver = new
            /**
             * @extends UserResolver<User>
             *
             * @implements RecordResolver<User>
             */
            class extends UserResolver implements RecordResolver
            {
                final public function resolve(): User
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<User>): Option<User>  $read
     * @return UserResolver<Option<User>>&OptionResolver<User>
     */
    protected static function makeOption(Closure $read): UserResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends UserResolver<Option<User>>
             *
             * @implements OptionResolver<User>
             */
            class extends UserResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<User>): Collection<int, User>  $read
     * @return UserResolver<Collection<int, User>>&CollectionResolver<User>
     */
    protected static function makeCollection(Closure $read): UserResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends UserResolver<Collection<int, User>>
             *
             * @implements CollectionResolver<User>
             */
            class extends UserResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<User>): LengthAwarePaginator<int, User>  $read
     * @return UserResolver<LengthAwarePaginator<int, User>>&PaginatorResolver<User>
     */
    protected static function makePaginator(Closure $read): UserResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends UserResolver<LengthAwarePaginator<int, User>>
             *
             * @implements PaginatorResolver<User>
             */
            class extends UserResolver implements PaginatorResolver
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
        $query = $this->readQuery(User::query());

        return $this->readFrom($query);
    }
}
