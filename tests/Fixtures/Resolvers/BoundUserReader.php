<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

/**
 * A class whose users are bound: the first to an id of the command, the second to a column of the first.
 */
final readonly class BoundUserReader
{
    /**
     * @param  UserResolver<User>  $picked
     * @param  UserResolver<User>  $beside
     */
    public function __construct(
        #[ResolvesAs(ModelResolver::ONE), Bind('userId')]
        private UserResolver $picked,
        #[ResolvesAs(ModelResolver::ONE), Bind('picked.id')]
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
