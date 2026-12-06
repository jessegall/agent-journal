<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Resolvers\Access\UserResolver;

/**
 * A class that asks for the users without saying in which shape: building it is refused.
 */
final readonly class UnshapedUserReader
{
    /**
     * @param  UserResolver<mixed>  $users
     */
    public function __construct(public UserResolver $users) {}
}
