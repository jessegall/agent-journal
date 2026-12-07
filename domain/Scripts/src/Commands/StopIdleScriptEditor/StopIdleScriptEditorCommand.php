<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopIdleScriptEditor;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class StopIdleScriptEditorCommand extends ScriptCommand
{
    public function __construct(public string $agentId, public string $bindingId, public int $generation) {}
}
