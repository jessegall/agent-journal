<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\SetScriptStoreValue;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;

#[Handles(SetScriptStoreValueCommand::class)]
final readonly class SetScriptStoreValueHandler extends CommandHandler
{
    /**
     * Gives the store its new value, or its first.
     *
     * @param  Option<Script>  $script
     * @param  Option<Actor>  $actor
     * @param  Option<ScriptStoreValue>  $storeValue
     * @param  SetScriptStoreValueData  $data
     * @return ScriptStoreValue
     */
    public function handle(
        Option $script,
        Option $actor,
        Option $storeValue,
        SetScriptStoreValueData $data,
    ): ScriptStoreValue {
        foreach ($storeValue as $found) {
            $found->updateWith($data);

            return $found;
        }

        return ScriptStoreValue::create($script, $actor, $data);
    }
}
