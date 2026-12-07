<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopScriptEditorBinding;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Eloquent\JournalModel;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\ScriptEditorBinding;

/**
 * Makes the one change of the script editor binding its command names.
 */
final readonly class StopScriptEditorBindingHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    public function handle(StopScriptEditorBindingCommand $command): void
    {
        $agent = $this->agent->resolve();

        $binding = $agent->scriptEditorBinding($command->bindingId);

        if ($this->isEditorBinding($binding)) {
            $binding->stop(CarbonImmutable::now());
        }
    }

    /** @phpstan-assert-if-true ScriptEditorBinding $binding */
    private function isEditorBinding(JournalModel|null $binding = null): bool
    {
        return $binding instanceof ScriptEditorBinding;
    }
}
