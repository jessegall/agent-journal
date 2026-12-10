<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Resolvers;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Guard;
use PhpOption\None;
use PhpOption\Option;

/**
 * The signed-in user, read fresh from its row; none for a guest.
 *
 * @extends AbstractResolver<Option<User>>
 */
#[Scoped]
final class AuthenticatedUserResolver extends AbstractResolver
{
    private function __construct(private readonly Guard $guard) {}

    /**
     * @return Option<User>
     */
    public function resolve(): Option
    {
        return parent::resolve();
    }

    /**
     * @return Option<User>
     */
    protected function resolveValue(): Option
    {
        $signedIn = $this->guard->user();

        if (! $this->isUser($signedIn)) {
            return None::create();
        }

        return UserResolver::option($signedIn->id)->resolve();
    }

    /** @phpstan-assert-if-true User $signedIn */
    private function isUser(mixed $signedIn): bool
    {
        return $signedIn instanceof User;
    }
}
