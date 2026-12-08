<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Actors\PresenceWindow;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Access\Scopes\UserResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The target resolver of the journal's users; who may see a user is decided where the user is shown, never here.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, User>
 */
class UserResolver extends ModelResolver
{
    use UserResolverScopes;

    /**
     * @return class-string<User>
     */
    public static function modelClass(): string
    {
        return User::class;
    }

    /**
     * The User of the id; a missing one is refused by name.
     *
     * @return UserResolver<User>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The User of the id, or none.
     *
     * @return UserResolver<Option<User>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every User of the ids, in key order; a missing one is refused by name.
     *
     * @return UserResolver<Collection<int, User>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * How many of these users were present at the moment, within the window.
     *
     * @param  list<string>  $ids
     * @return UserResolver<int>
     */
    public static function countPresentAmong(array $ids, CarbonImmutable $observedAt, PresenceWindow $window): self
    {
        return self::reading(static fn (JournalBuilder $query) => $query->whereKey($ids)->presentAt($observedAt, $window)->count());
    }

    /**
     * The user with this email; a missing one fails the read.
     *
     * @return ScopedRecordSelection<User>
     */
    public static function withEmail(string $email): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withEmail($email));
    }

    /**
     * The id of the user with this email address, the journal's owner; none when no such user exists yet.
     *
     * @return UserResolver<string|null>
     */
    public static function ownerIdFor(string $email): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOwnerIdFor($query, $email));
    }

    /**
     * @param  JournalBuilder<User>  $query
     */
    private static function readOwnerIdFor(JournalBuilder $query, string $email): string|null
    {
        $id = $query->withEmail($email)->value('id');

        if (self::isIdText($id)) {
            return $id;
        }

        return null;
    }

    /**
     * Whether a user of the id exists and is not disabled.
     *
     * @return UserResolver<bool>
     */
    public static function isEnabledUser(string $id): self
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
     * @return ScopedRecordSelection<User>
     */
    public static function byIdAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->byId());
    }

    /** @phpstan-assert-if-true string $id */
    private static function isIdText(mixed $id): bool
    {
        return is_string($id);
    }
}
