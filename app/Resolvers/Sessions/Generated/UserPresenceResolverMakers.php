<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\UserPresenceResolver;
use App\Sessions\Models\UserPresence;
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
 * The standard makers of UserPresenceResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<UserPresence>
 *
 * @phpstan-type UserPresenceRecordResult UserPresenceResolver<UserPresence>&RecordResolver<UserPresence>
 * @phpstan-type UserPresenceOptionResult UserPresenceResolver<Option<UserPresence>>&OptionResolver<UserPresence>
 * @phpstan-type UserPresenceCollectionResult UserPresenceResolver<Collection<int, UserPresence>>&CollectionResolver<UserPresence>
 * @phpstan-type UserPresencePaginatorResult UserPresenceResolver<LengthAwarePaginator<int, UserPresence>>&PaginatorResolver<UserPresence>
 */
trait UserPresenceResolverMakers
{
    /**
     * @use ResolvesRecords<UserPresence, UserPresenceRecordResult, UserPresenceOptionResult, UserPresenceCollectionResult, UserPresencePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return UserPresenceResolver<UserPresence> & RecordResolver<UserPresence>
     */
    protected static function scopeOneById(string $id): UserPresenceResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return UserPresenceResolver<Option<UserPresence>> & OptionResolver<UserPresence>
     */
    protected static function scopeOptionalById(string $id): UserPresenceResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return UserPresenceResolver<Collection<int, UserPresence>> & CollectionResolver<UserPresence>
     */
    protected static function scopeManyById(string ...$ids): UserPresenceResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return UserPresenceResolver<LengthAwarePaginator<int, UserPresence>> & PaginatorResolver<UserPresence>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): UserPresenceResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<UserPresence>): mixed) | RecordScope<UserPresence>  $scope
     * @return UserPresenceResolver<UserPresence> & RecordResolver<UserPresence>
     */
    public static function oneInScope(callable|RecordScope $scope): UserPresenceResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<UserPresence>): mixed) | RecordScope<UserPresence>  $scope
     * @return UserPresenceResolver<Option<UserPresence>> & OptionResolver<UserPresence>
     */
    public static function optionalInScope(callable|RecordScope $scope): UserPresenceResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<UserPresence>): mixed) | RecordScope<UserPresence>  $scope
     * @return UserPresenceResolver<Collection<int, UserPresence>> & CollectionResolver<UserPresence>
     */
    public static function manyInScope(callable|RecordScope $scope): UserPresenceResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<UserPresence>): mixed) | RecordScope<UserPresence>  $scope
     * @return UserPresenceResolver<LengthAwarePaginator<int, UserPresence>> & PaginatorResolver<UserPresence>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): UserPresenceResolver&PaginatorResolver {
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
     * A resolver of UserPresence records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<UserPresence>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<UserPresence>
     */
    public static function modelClass(): string
    {
        return UserPresence::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(UserPresence::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(UserPresence::class);
    }

    /**
     * @param  Closure(JournalBuilder<UserPresence>): UserPresence  $read
     * @return UserPresenceResolver<UserPresence>&RecordResolver<UserPresence>
     */
    protected static function makeRecord(Closure $read): UserPresenceResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends UserPresenceResolver<UserPresence>
             *
             * @implements RecordResolver<UserPresence>
             */
            class extends UserPresenceResolver implements RecordResolver
            {
                final public function resolve(): UserPresence
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<UserPresence>): Option<UserPresence>  $read
     * @return UserPresenceResolver<Option<UserPresence>>&OptionResolver<UserPresence>
     */
    protected static function makeOption(Closure $read): UserPresenceResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends UserPresenceResolver<Option<UserPresence>>
             *
             * @implements OptionResolver<UserPresence>
             */
            class extends UserPresenceResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<UserPresence>): Collection<int, UserPresence>  $read
     * @return UserPresenceResolver<Collection<int, UserPresence>>&CollectionResolver<UserPresence>
     */
    protected static function makeCollection(Closure $read): UserPresenceResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends UserPresenceResolver<Collection<int, UserPresence>>
             *
             * @implements CollectionResolver<UserPresence>
             */
            class extends UserPresenceResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<UserPresence>): LengthAwarePaginator<int, UserPresence>  $read
     * @return UserPresenceResolver<LengthAwarePaginator<int, UserPresence>>&PaginatorResolver<UserPresence>
     */
    protected static function makePaginator(Closure $read): UserPresenceResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends UserPresenceResolver<LengthAwarePaginator<int, UserPresence>>
             *
             * @implements PaginatorResolver<UserPresence>
             */
            class extends UserPresenceResolver implements PaginatorResolver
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
        $query = $this->readQuery(UserPresence::query());

        return $this->readFrom($query);
    }
}
