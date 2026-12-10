<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\Scopes\Active;

/**
 * A chat handler that works only in a chat that is not being removed: the chat it reads is limited to such a one.
 */
#[Scoped(Chat::class, Active::class)]
interface ActiveChatHandler {}
