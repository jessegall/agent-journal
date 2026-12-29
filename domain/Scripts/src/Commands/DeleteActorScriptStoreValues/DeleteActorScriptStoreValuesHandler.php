<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteActorScriptStoreValues;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use Domain\Scripts\Models\ScriptStoreValue;

#[Handles(DeleteActorScriptStoreValuesCommand::class)]
#[ReadsWholeTable('only when an actor is deleted', ['script_store_values'])]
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
