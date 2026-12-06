<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

/**
 * The records of the signed-in actor, which must be an agent; a signed-in user is refused.
 */
final readonly class AuthenticatedAgent extends AuthenticatedActor {}
