<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a message, its readers or an upload.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class MessageCommand extends Command {}
