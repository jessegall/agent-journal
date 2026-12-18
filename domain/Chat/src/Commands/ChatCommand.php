<?php

declare(strict_types=1);

namespace Domain\Chat\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command of a chat.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class ChatCommand extends Command {}
