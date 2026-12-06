<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

/**
 * A class whose users are scoped to the one its entry picks, with a second parameter that declares no scope of its own.
 */
#[Scoped(User::class, [new IdScope(new EntryValue('pick.userId'))])]
final readonly class PickedUserReader
{
    /**
     * @param  UserResolver<mixed> & CollectionResolver<User>  $users
     * @param  UserResolver<mixed> & CollectionResolver<User>  $everyUser
     */
    public function __construct(
        private UserResolver&CollectionResolver $users,
        #[Scoped]
        private UserResolver&CollectionResolver $everyUser,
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
}
