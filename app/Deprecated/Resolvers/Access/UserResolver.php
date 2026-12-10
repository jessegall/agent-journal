<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Access;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The target resolver of the journal's users; who may see a user is decided where the user is shown, never here.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, User>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method UserResolver<T> byId(string $id)
 * @method UserResolver<T> byIds(list<string> $ids)
 * @method UserResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method UserResolver<T> ignoringMissing()
 * @method UserResolver<T> withEmail(string $email)
 * @method UserResolver<T> inIdOrder()
 * @method UserResolver<T> firstMade()
 * @method UserResolver<T> setupOwner()
 * @method UserResolver<T> ofDefaultInbox(string $defaultInboxId)
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return UserResolver<User>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return UserResolver<Option<User>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return UserResolver<Collection<int, User>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return UserResolver<LengthAwarePaginator<int, User>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
