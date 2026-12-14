<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScriptStoreValues;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Models\Script;

#[Handles(DeleteScriptStoreValuesCommand::class)]
final readonly class DeleteScriptStoreValuesHandler extends CommandHandler
{
    /**
     * Deletes each value of the script.
     */
    public function handle(Script $script): Script
    {
        foreach ($script->allStoreValues() as $storeValue) {
            $storeValue->delete();
        }

        return $script;
    }
}
