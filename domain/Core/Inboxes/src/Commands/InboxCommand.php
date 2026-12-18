<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on an inbox or its members.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class InboxCommand extends Command {}
