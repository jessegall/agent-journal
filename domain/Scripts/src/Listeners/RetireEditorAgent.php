<?php

declare(strict_types=1);

namespace Domain\Scripts\Listeners;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Bus\Contracts\Events\Listener;
use Domain\Scripts\Events\ScriptEditorRemoved;
use Generator;

/**
 * Retires the agent of a removed script editor, which also takes it out of its chat.
 */
final readonly class RetireEditorAgent implements Listener
{
    /**
     * @return Generator<int, RetireAgentCommand, mixed, void>
     */
    public function handle(ScriptEditorRemoved $removed): Generator
    {
        yield new RetireAgentCommand($removed->agentId);
    }
}
