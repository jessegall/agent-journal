<?php

declare(strict_types=1);

namespace Domain\Scripts\Listeners;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Bus\Contracts\Events\Listener;
use Domain\Scripts\Events\ScriptEditorRemoved;

/**
 * Retires the agent of a removed script editor, which also takes it out of its chat.
 */
final readonly class RetireEditorAgent implements Listener
{
    public function handle(ScriptEditorRemoved $removed): RetireAgentCommand
    {
        return new RetireAgentCommand($removed->agentId);
    }
}
