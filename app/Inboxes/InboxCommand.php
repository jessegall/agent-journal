<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Inboxes domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class InboxCommand extends Command implements CommandEntity, InboxEntity {}
