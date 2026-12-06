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
use PhpOption\Option;

/**
 * A class whose second user is read by a column of its first, which may be absent: then the second is absent too.
 */
#[Scoped(User::class, [new IdScope(new EntryValue('pick.userId'))])]
final readonly class UserBesideOptionalUser
{
    /**
     * @param  UserResolver<Option<User>>  $picked
     * @param  UserResolver<Option<User>>  $beside
     */
    public function __construct(
        #[ResolvesAs(ModelResolver::OPTION)]
        private UserResolver $picked,
        #[ResolvesAs(ModelResolver::OPTION)]
        #[Scoped([new IdScope(new EntryValue('picked.id'))])]
        private UserResolver $beside,
    ) {}

    public function hasPicked(): bool
    {
        return $this->picked->resolve()->isDefined();
    }

    public function hasBeside(): bool
    {
        return $this->beside->resolve()->isDefined();
    }
}
