<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Models\Script;

#[Handles(DeleteScriptCommand::class)]
final readonly class DeleteScriptHandler extends CommandHandler
{
    /**
     * Deletes the script.
     */
    public function handle(Script $script): void
    {
        $script->delete();
    }
}
