<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Access\Models\User;
use App\Support\Resolver\Attributes\When;

// ----------[ Checks ]----------

#[When(User::class)]

/**
 * A class that checks a user but has no resolver that reads one.
 */
final readonly class UncheckedModelReader {}
