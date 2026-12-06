<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\OptionResolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\None;
use PhpOption\Option;

/**
 * The signed-in user, read again so a user removed since signing in is none; a guest is none without a query.
 *
 * @extends UserResolver<Option<User>>
 *
 * @implements OptionResolver<User>
 */
#[Scoped]
final class AuthenticatedUserResolver extends UserResolver implements OptionResolver
{
    private function __construct()
    {
        parent::__construct(self::signedIn(...));
    }

    /**
     * @return Option<User>
     */
    public function resolve(): Option
    {
        return parent::resolve();
    }

    /**
     * @param  JournalBuilder<User>  $visible
     * @return Option<User>
     */
    private static function signedIn(JournalBuilder $visible, User|null $user): Option
    {
        if ($user === null) {
            return None::create();
        }

        return $visible->option();
    }
}
