<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopIdleScriptEditor;

use App\Bus\Attributes\HandledBy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 */
#[HandledBy(StopIdleScriptEditorHandler::class)]
final readonly class StopIdleScriptEditorCommand extends ScriptCommand
{
    public function __construct(public string $agentId, public string $bindingId, public int $generation) {}
}
