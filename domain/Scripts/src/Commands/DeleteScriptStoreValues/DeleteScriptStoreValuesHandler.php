<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScriptStoreValues;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Models\Script;

#[Handles(DeleteScriptStoreValuesCommand::class)]
final readonly class DeleteScriptStoreValuesHandler extends CommandHandler
{
    /**
     * Deletes the values the actor may clear: what the script keeps for itself, for the actor and for who works for the
     * same user. What it keeps for others stays.
     */
    public function handle(Script $script, Actor $actor): Script
    {
        $script->clearStoreBy($actor);

        return $script;
    }
}
