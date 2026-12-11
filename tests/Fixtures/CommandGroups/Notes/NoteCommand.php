<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the notes subject extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class NoteCommand extends Command {}
