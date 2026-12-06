<?php

declare(strict_types=1);

namespace App\Profiles\Commands\StopIdleScriptEditor;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ScriptEditorBinding;
use App\Support\Time\Contracts\ServerClock;
use Generator;

#[AtomicChildren('Stopping the agent and closing the idle deadline commit together.')]
final readonly class StopIdleScriptEditorHandler implements CommandHandler
{
    public function __construct(private ServerClock $clock) {}

    /**
     * @return Generator<int, StopAgentCommand, null, null>
     */
    public function handle(StopIdleScriptEditorCommand $command): Generator
    {
        $binding = ScriptEditorBinding::locked()->findOrFail($command->bindingId);
        $now = $this->clock->now();

        if (! $binding->isDue($command->generation, $now)) {
            return null;
        }

        if (AgentSession::findLiveOf($binding->agent_id) !== null) {
            yield new StopAgentCommand($binding->agent_id);
        }

        $binding->stop($now);

        return null;
    }
}
