<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopIdleScriptEditor;

use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 *
 * @deprecated
 */
final readonly class StopIdleScriptEditorCommand extends ScriptCommand
{
    public function __construct(public string $agentId, public string $bindingId, public int $generation) {}
}
