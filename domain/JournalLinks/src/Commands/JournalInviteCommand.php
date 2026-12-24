<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on an invite for another journal.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class JournalInviteCommand extends Command {}
