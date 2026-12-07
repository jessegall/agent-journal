<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopIdleScriptEditor;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorBindingResolver;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(ScriptEditorBinding::class, new PredicateScope('acrossActors'))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class StopIdleScriptEditorHandler implements CommandHandler
{
    /**
     * @param  ScriptEditorBindingResolver<ScriptEditorBinding>  $binding
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('agent')]
        private ScriptEditorBindingResolver $binding,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, StopAgentCommand, null, void>
     */
    public function handle(StopIdleScriptEditorCommand $command): Generator
    {
        $binding = $this->binding->resolve();

        $now = $this->clock->now();

        if (! $binding->isDue($command->generation, $now)) {
            return;
        }

        if ($binding->agent->hasRunningAgentSessions()) {
            yield new StopAgentCommand($binding->owningActor()->id);
        }

        $binding->stop($now);
    }
}
