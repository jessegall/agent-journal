<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Support\Resolver\Attributes\Validate;

// ----------[ Validation ]----------

#[Validate(User::class)]

/**
 * A class that validates a user but has no resolver that reads one.
 */
final readonly class UnreadModelValidator {}
