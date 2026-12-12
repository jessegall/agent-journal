<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScriptRevision;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRevision;

#[Handles(CreateScriptRevisionCommand::class)]
final readonly class CreateScriptRevisionHandler extends CommandHandler
{
    /**
     * Saves the working copy as the script's next revision and runs it from now on.
     */
    public function handle(Script $script, Actor $actor): ScriptRevision
    {
        $revision = $script->createRevision($actor);

        $script->adoptRevision($revision);

        return $revision;
    }
}
