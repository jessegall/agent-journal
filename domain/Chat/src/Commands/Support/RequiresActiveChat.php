<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Support;

use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\NotRemovingScope;
use Domain\Chat\Models\Chat;

/**
 * A chat handler that works only in a chat that is not being removed: the chat it reads is limited to such a one.
 */
#[Scoped(Chat::class, NotRemovingScope::class)]
interface RequiresActiveChat {}
