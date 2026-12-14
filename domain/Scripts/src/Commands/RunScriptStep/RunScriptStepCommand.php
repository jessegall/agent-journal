<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RunScriptStep;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\RunScriptStepData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Runs\StoreChange;
use PhpOption\Option;

final readonly class RunScriptStepCommand extends ScriptCommand
{
    /**
     * @param  string  $scriptId
     * @param  string  $runId
     * @param  Option<string>  $storeScriptId  the script whose store the step changes; none for a global store or no change
     * @param  Option<string>  $storeActorId  the actor whose store the step changes; none for a store of no actor
     * @param  Option<string>  $storeValueId  the value the store keeps now; none while it keeps none
     * @param  Option<Command>  $effect  the command the step gives
     * @param  Option<StoreChange>  $storeChange  what the step does to a store
     * @param  RunScriptStepData  $data
     */
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
        public string $runId,
        #[Target(Script::class)]
        public Option $storeScriptId,
        #[Target(Actor::class)]
        public Option $storeActorId,
        #[Target(ScriptStoreValue::class)]
        public Option $storeValueId,
        public Option $effect,
        public Option $storeChange,
        public RunScriptStepData $data,
    ) {}
}
