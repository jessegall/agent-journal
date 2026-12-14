<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteActorScriptStoreValues;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Models\ScriptStoreValue;

#[Handles(DeleteActorScriptStoreValuesCommand::class)]
final readonly class DeleteActorScriptStoreValuesHandler extends CommandHandler
{
    /**
     * Deletes each value kept for the actor.
     */
    public function handle(DeleteActorScriptStoreValuesCommand $command): void
    {
        foreach (ScriptStoreValue::query()->keptForActor($command->actorId)->get() as $storeValue) {
            $storeValue->delete();
        }
    }
}
