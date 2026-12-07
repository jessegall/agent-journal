<?php

declare(strict_types=1);

namespace App\Profiles\Commands\StopIdleScriptEditor;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;
use App\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class StopIdleScriptEditorCommand extends ProfileCommand
{
    public function __construct(public string $agentId, public string $bindingId, public int $generation) {}
}
