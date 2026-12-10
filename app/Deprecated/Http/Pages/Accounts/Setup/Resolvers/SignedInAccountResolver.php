<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup\Resolvers;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Http\Pages\Resolvers\AuthenticatedUserResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Resolver;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Container\Attributes\Scoped;

/**
 * The account setup just made and signed in, for the steps after Create account; a guest is sent to sign in.
 *
 * @extends AbstractResolver<User>
 */
#[Scoped]
final class SignedInAccountResolver extends AbstractResolver
{
    public function __construct(#[Resolver]
        private readonly AuthenticatedUserResolver $signedIn) {}

    protected function resolveValue(): User
    {
        return $this->signedIn->resolve()->getOrThrow(new AuthenticationException());
    }
}
