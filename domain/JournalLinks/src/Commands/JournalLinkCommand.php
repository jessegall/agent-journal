<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a chat shared with another journal.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class JournalLinkCommand extends Command {}
