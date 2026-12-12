<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\UpdateScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;

#[Handles(UpdateScriptCommand::class)]
final readonly class UpdateScriptHandler extends CommandHandler
{
    /**
     * Updates the script.
     */
    public function handle(Script $script, Actor $actor, UpdateScriptData $data): Script
    {
        $script->updateWith($actor, $data);

        return $script;
    }
}
