<?php

declare(strict_types=1);

namespace App\Profiles\Commands\StopIdleScriptEditor;

use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\Agent;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ScriptEditorBinding;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Generator;

#[Atomic]
final readonly class StopIdleScriptEditorHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('currentScriptEditorBinding')]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, StopAgentCommand, null, void>
     */
    public function handle(StopIdleScriptEditorCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $now = $this->clock->now();
        $binding = $this->dueBinding($agent, $command, $now);

        if ($binding === null) {
            return;
        }

        if ($agent->hasRunningAgentSessions()) {
            yield new StopAgentCommand($agent->id);
        }

        $binding->stop($now);
    }

    private function dueBinding(
        Agent $agent,
        StopIdleScriptEditorCommand $command,
        CarbonImmutable $now,
    ): ScriptEditorBinding|null {
        $binding = $agent->currentScriptEditorBinding;

        if ($binding === null || $binding->id !== $command->bindingId) {
            return null;
        }

        return $binding->isDue($command->generation, $now) ? $binding : null;
    }
}
