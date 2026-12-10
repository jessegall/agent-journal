<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Resolvers\Access\Concerns\UserResolverIdeSupport;
use App\Resolvers\Access\Scopes\UserResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;

/**
 * The target resolver of the journal's users; who may see a user is decided where the user is shown, never here.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, User>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static UserResolver<User> one(string $id)
 * @method static UserResolver<Option<User>> option(string $id)
 * @method static UserResolver<Collection<int, User>> collection(string|iterable ...$ids)
 * @method UserResolver<T> byId(string $id)
 * @method UserResolver<T> byIds(list<string> $ids)
 * @method UserResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method UserResolver<T> ignoringMissing()
 * @method UserResolver<T> withEmail(string $email)
 * @method UserResolver<T> inIdOrder()
 * @method UserResolver<T> firstMade()
 * @method UserResolver<T> setupOwner()
 * @method UserResolver<T> ofDefaultInbox(string $defaultInboxId)
 */
class UserResolver extends ModelResolver
{
    /**
     * @return class-string<User>
     */
    public static function modelClass(): string
    {
        return User::class;
    }
}
