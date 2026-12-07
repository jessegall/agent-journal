<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopIdleScriptEditor;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Eloquent\JournalModel;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Domain\Scripts\Commands\StopScriptEditorBinding\StopScriptEditorBindingCommand;
use Domain\Scripts\Models\ScriptEditorBinding;
use Generator;

#[Atomic]

#[RunContext(CommandEntry::DriverWorker, 'idle script editor')]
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
     * @return Generator<int, StopAgentCommand|StopScriptEditorBindingCommand, null, void>
     */
    public function handle(StopIdleScriptEditorCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $now = $this->clock->now();
        $binding = $agent->currentScriptEditorBinding;

        if ($this->hasNoDueEditorBinding($binding, $command, $now)) {
            return;
        }

        if ($agent->hasRunningAgentSessions()) {
            yield new StopAgentCommand($agent->id);
        }

        yield new StopScriptEditorBindingCommand($agent->id, $binding->id);
    }

    /** @phpstan-assert-if-false =\Domain\Scripts\Models\ScriptEditorBinding $binding */
    private function hasNoDueEditorBinding(
        JournalModel|null $binding,
        StopIdleScriptEditorCommand $command,
        CarbonImmutable $now,
    ): bool {
        return ! $binding instanceof ScriptEditorBinding
            || $binding->id !== $command->bindingId
            || ! $binding->isDue($command->generation, $now);
    }
}
