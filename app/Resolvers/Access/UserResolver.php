<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Resolvers\Access\Generated\UserResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The subject resolver of the journal's users; who may see a user is decided where the user is shown, never here.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<User>
 *
 * @method static UserResolver<User> & RecordResolver<User> oneById(string $id)
 * @method static UserResolver<Option<User>> & OptionResolver<User> optionalById(string $id)
 * @method static UserResolver<Collection<int, User>> & CollectionResolver<User> manyById(string ...$ids)
 * @method static UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<User, UserResolver<User> & RecordResolver<User>, UserResolver<Option<User>> & OptionResolver<User>, UserResolver<Collection<int, User>> & CollectionResolver<User>, UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>> withEmail(string $email)
 * @method static UserResolver<string|null> ownerIdFor(string $email)
 * @method static UserResolver<list<string>> personalValues()
 * @method static UserResolver<list<string>> enabledIds(int $limit)
 * @method static UserResolver<bool> isEnabledUser(string $id)
 * @method static ScopedRecordSelection<User, UserResolver<User> & RecordResolver<User>, UserResolver<Option<User>> & OptionResolver<User>, UserResolver<Collection<int, User>> & CollectionResolver<User>, UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>> byIdAmong(list<string> $ids)
 */
class UserResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use UserResolverMakers<T>
     */
    use UserResolverMakers;

    /**
     * The user with this email; a missing one fails the read.
     *
     * @return ScopedRecordSelection<User, UserResolver<User> & RecordResolver<User>, UserResolver<Option<User>> & OptionResolver<User>, UserResolver<Collection<int, User>> & CollectionResolver<User>, UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>>
     */
    protected static function scopeWithEmail(string $email): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withEmail($email));
    }

    /**
     * The id of the user with this email address, the journal's owner; none when no such user exists yet.
     *
     * @return UserResolver<string|null>
     */
    protected static function scopeOwnerIdFor(string $email): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOwnerIdFor($query, $email));
    }

    /**
     * @param  JournalBuilder<User>  $query
     */
    private static function readOwnerIdFor(JournalBuilder $query, string $email): string|null
    {
        $id = $query->withEmail($email)->value('id');

        if (is_string($id)) {
            return $id;
        }

        return null;
    }

    /**
     * Every user's name and email: the personal values a recording made on this journal must never hold.
     *
     * @return UserResolver<list<string>>
     */
    protected static function scopePersonalValues(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPersonalValues($query));
    }

    /**
     * @param  JournalBuilder<User>  $query
     * @return list<string>
     */
    private static function readPersonalValues(JournalBuilder $query): array
    {
        $users = $query->get(['name', 'email']);

        $values = $users->map(fn (User $user) => [
            $user->name,
            $user->email,
        ]);

        return array_merge(...$values->all());
    }

    /**
     * The ids of the users not disabled, by name, at most this many.
     *
     * @return UserResolver<list<string>>
     */
    protected static function scopeEnabledIds(int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readEnabledIds($query, $limit));
    }

    /**
     * @param  JournalBuilder<User>  $query
     * @return list<string>
     */
    private static function readEnabledIds(JournalBuilder $query, int $limit): array
    {
        $userIds = $query
            ->enabled()
            ->byName()
            ->limit($limit)
            ->pluck('id')
            ->all();

        $ids = array_map(strval(...), $userIds);

        return array_values($ids);
    }

    /**
     * Whether a user of the id exists and is not disabled.
     *
     * @return UserResolver<bool>
     */
    protected static function scopeIsEnabledUser(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsEnabledUser($query, $id));
    }

    /**
     * @param  JournalBuilder<User>  $query
     */
    private static function readIsEnabledUser(JournalBuilder $query, string $id): bool
    {
        return $query->whereKey($id)->enabled()->exists();
    }

    /**
     * These users, in id order.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<User, UserResolver<User> & RecordResolver<User>, UserResolver<Option<User>> & OptionResolver<User>, UserResolver<Collection<int, User>> & CollectionResolver<User>, UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>>
     */
    protected static function scopeByIdAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->byId());
    }
}
