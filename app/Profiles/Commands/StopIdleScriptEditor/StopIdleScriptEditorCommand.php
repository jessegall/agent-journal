<?php

declare(strict_types=1);

namespace App\Profiles\Commands\StopIdleScriptEditor;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class StopIdleScriptEditorCommand extends Command
{
    public function __construct(public string $bindingId, public int $generation) {}
}
