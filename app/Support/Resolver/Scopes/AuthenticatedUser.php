<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

/**
 * The records of the signed-in actor, which must be a user; a signed-in agent is refused.
 */
final readonly class AuthenticatedUser extends AuthenticatedActor {}
