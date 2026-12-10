<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Bus\Command;

/**
 * The base every command of the Chat domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ChatCommand extends Command {}
