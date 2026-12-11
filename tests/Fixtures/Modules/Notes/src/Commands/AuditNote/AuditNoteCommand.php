<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\AuditNote;

use App\Deprecated\Bus\Command;

/**
 * Writes a note and dispatches its audit with a plain dispatch from the handler, then fails when asked to.
 *
 * @extends Command<int>
 */
final readonly class AuditNoteCommand extends Command
{
    public function __construct(public string $text, public bool $fails = false) {}
}
