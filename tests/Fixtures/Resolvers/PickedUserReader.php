<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Deprecated\Support\Resolver\Attributes\Resolve;
use App\Deprecated\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Deprecated\Support\Resolver\Scopes\IdScope;
use App\Deprecated\Models\Support\JournalBuilder;
use Closure;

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
     * @param  UserResolver<Collection<int, User>>  $methodPickedUsers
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
        #[Scoped(self::pickedOnly(...), reset: true)]
        #[Resolve(Resolve::COLLECTION)]
        private UserResolver $methodPickedUsers,
    ) {}

    /**
     * The narrowing to the user the pick names, written as a method of the class.
     *
     * @return Closure(JournalBuilder<User>): mixed
     */
    public static function pickedOnly(UserPick $pick): Closure
    {
        return static fn (JournalBuilder $query) => $query->whereKey($pick->userId);
    }

    public function methodPickedCount(): int
    {
        return $this->methodPickedUsers->resolve()->count();
    }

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
