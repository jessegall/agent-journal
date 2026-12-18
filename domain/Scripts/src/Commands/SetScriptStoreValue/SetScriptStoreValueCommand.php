<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\SetScriptStoreValue;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Resources\ScriptStoreValueResource;

/**
 * Gives a store of a script a value: the one it has, or a first one.
 *
 * @extends ScriptCommand<ScriptStoreValueResource>
 */
final readonly class SetScriptStoreValueCommand extends ScriptCommand
{
    /**
     * @param  Option<string>  $scriptId  the script the value is for; none for a value every script shares
     * @param  Option<string>  $actorId  the actor the value is for; none for a value of the script alone
     * @param  Option<string>  $storeValueId  the value the store has; none before its first
     * @param  SetScriptStoreValueData  $data
     */
    public function __construct(
        #[Target(Script::class)]
        public Option $scriptId,
        #[Target(Actor::class)]
        public Option $actorId,
        #[Target(ScriptStoreValue::class)]
        public Option $storeValueId,
        public SetScriptStoreValueData $data,
    ) {}
}
