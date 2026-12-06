<?php

declare(strict_types=1);

namespace App\Profiles\Commands\StopIdleScriptEditor;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\Scopes\LiveSessionScope;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Generator;

#[AtomicChildren('Stopping the agent and closing the idle deadline commit together.')]
final readonly class StopIdleScriptEditorHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ScriptEditorBindingResolver $binding,

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, StopAgentCommand, null, null>
     */
    public function handle(StopIdleScriptEditorCommand $command): Generator
    {
        $bindingId = $command->bindingId;

        $binding = $this->binding->withScope(fn (JournalBuilder $query) => $query->whereKey($bindingId))
            ->locked()
            ->one()
            ->resolve();

        $now = $this->clock->now();

        if (! $binding->isDue($command->generation, $now)) {
            return null;
        }

        $live = $this->session->withScope(new LiveSessionScope($binding->agent_id))->optional()->resolve();

        if ($live->isDefined()) {
            yield new StopAgentCommand($binding->agent_id);
        }

        $binding->stop($now);

        return null;
    }
}
