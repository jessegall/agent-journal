<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Access\Concerns\UserResolverIdeSupport;
use App\Resolvers\Access\Scopes\UserResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The target resolver of the journal's users; who may see a user is decided where the user is shown, never here.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, User>
 */
class UserResolver extends ModelResolver
{
    use UserResolverIdeSupport;
    use UserResolverScopes;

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

    /** @phpstan-assert-if-true string $id */
    private static function isIdText(mixed $id): bool
    {
        return is_string($id);
    }
}
