<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\EngineCopyNote;

use App\Engine\Bus\Command;

/**
 * An engine command that runs WriteNote, which does not allow the engine, as a nested command.
 *
 * @extends Command<int>
 */
final readonly class EngineCopyNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
