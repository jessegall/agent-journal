<?php

declare(strict_types=1);

namespace App\Messages;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Messages domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class MessageCommand extends Command implements CommandEntity, MessageEntity {}
