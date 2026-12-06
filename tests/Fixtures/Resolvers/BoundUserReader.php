<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

/**
 * A class whose user is bound to the id its command carries as userId, and names no delegate: it reads one record.
 */
final readonly class BoundUserReader
{
    /**
     * @param  UserResolver<User>  $picked
     */
    public function __construct(
        #[Bind('userId')]
        private UserResolver $picked,
    ) {}

    public function pickedId(): string
    {
        return $this->picked->resolve()->id;
    }
}
