<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Support\Resolver\Attributes\Requires;

// ----------[ Requirements ]----------

#[Requires(User::class)]

/**
 * A class that requires a user but has no resolver that reads one.
 */
final readonly class UnreadModelRequirer {}
