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

/**
 * A class given the users as a collection by its parameter's type alone.
 */
final readonly class EveryUserReader
{
    /**
     * @param  UserResolver<Collection<int, User>>  $users
     */
    public function __construct(#[Resolve(Resolve::COLLECTION)] private UserResolver $users) {}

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
