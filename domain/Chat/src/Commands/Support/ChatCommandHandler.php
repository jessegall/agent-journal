<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Domain\Chat\Models\Chat;

/**
 * The base of every Chat handler. The chat a handler reads is the one of the inbox its command names.
 *
 * @deprecated
 */
abstract readonly class ChatCommandHandler implements CommandHandler {}
