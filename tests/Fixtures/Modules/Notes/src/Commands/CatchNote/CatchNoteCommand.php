<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CatchNote;

use App\Deprecated\Bus\Command;

/**
 * Writes its own note, then yields a failing note and catches its failure.
 *
 * @extends Command<int>
 */
final readonly class CatchNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
