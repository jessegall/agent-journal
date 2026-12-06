<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Support;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use Domain\Chat\Models\Chat;

// ----------[ Resolver Scopes ]----------

#[Scoped(Chat::class, new InboxScope())]

/**
 * The base of every Chat handler. The chat a handler reads is the one of the inbox its command names.
 */
abstract readonly class ChatCommandHandler implements CommandHandler {}
