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
}
