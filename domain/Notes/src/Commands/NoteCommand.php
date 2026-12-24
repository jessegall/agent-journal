<?php

declare(strict_types=1);

namespace Domain\Notes\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a note.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class NoteCommand extends Command {}
