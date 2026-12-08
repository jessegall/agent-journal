<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdScope;

/**
 * A class whose users are scoped to the one its entry picks, with a parameter that resets that scope and one that adds
 * a scope of its own to it.
 */
#[Scoped(User::class, [new IdScope('userId')])]
final readonly class PickedUserReader
{
    /**
     * @param  UserResolver<Collection<int, User>>  $users
     * @param  UserResolver<Collection<int, User>>  $everyUser
     * @param  UserResolver<Collection<int, User>>  $namedUsers
     */
    public function __construct(
        #[Resolve(Resolve::COLLECTION)]
        private UserResolver $users,
        #[Scoped(reset: true)]
        #[Resolve(Resolve::COLLECTION)]
        private UserResolver $everyUser,
        #[Scoped(UserResolver::BY_NAME)]
        #[Resolve(Resolve::COLLECTION)]
        private UserResolver $namedUsers,
    ) {}

    /**
     * @return list<string>
     */
    public function pickedIds(): array
    {
        $users = $this->users->resolve()->all();

        return array_values(array_map(self::idOf(...), $users));
    }

    private static function idOf(User $user): string
    {
        return $user->id;
    }

    public function everyUserCount(): int
    {
        return $this->everyUser->resolve()->count();
    }

    public function namedUserCount(): int
    {
        return $this->namedUsers->resolve()->count();
    }
}
