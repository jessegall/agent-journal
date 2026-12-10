<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Models\Script;

#[Handles(CreateScriptCommand::class)]
final readonly class CreateScriptHandler extends CommandHandler
{
    /**
     * Creates the script.
     */
    public function handle(Actor $actor, CreateScriptData $data): Script
    {
        return Script::create($actor, $data);
    }
}
