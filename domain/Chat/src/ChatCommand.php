<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Chat domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ChatCommand extends Command implements ChatEntity, CommandEntity {}
