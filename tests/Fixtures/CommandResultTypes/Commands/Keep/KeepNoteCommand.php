<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandResultTypes\Commands\Keep;

use App\Deprecated\Bus\Command;

/**
 * Keeps a note and gives back its id: a declared value passes.
 *
 * @extends Command<string>
 */
final readonly class KeepNoteCommand extends Command {}
