<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Contracts\CollectionResolver;

/**
 * A class given the users as a collection by its parameter's type alone.
 */
final readonly class EveryUserReader
{
    /**
     * @param  UserResolver<mixed> & CollectionResolver<User>  $users
     */
    public function __construct(private UserResolver & CollectionResolver $users) {}

    /**
     * @return list<string>
     */
    public function names(): array
    {
        $users = $this->users->resolve()->all();

        return array_values(array_map(self::nameOf(...), $users));
    }

    private static function nameOf(User $user): string
    {
        return $user->name;
    }
}
