<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

/**
 * A class whose second user is read by a column of its first: the scope names the earlier property, picked.id.
 */
#[Scoped(User::class, [new IdScope(new EntryValue('pick.userId'))])]
final readonly class UserBesidePickedUser
{
    /**
     * @param  UserResolver<User>  $picked
     * @param  UserResolver<User>  $beside
     */
    public function __construct(
        #[ResolvesAs(ModelResolver::ONE)]
        private UserResolver $picked,
        #[ResolvesAs(ModelResolver::ONE)]
        #[Scoped([new IdScope(new EntryValue('picked.id'))])]
        private UserResolver $beside,
    ) {}

    public function pickedId(): string
    {
        return $this->picked->resolve()->id;
    }

    public function besideId(): string
    {
        return $this->beside->resolve()->id;
    }
}
