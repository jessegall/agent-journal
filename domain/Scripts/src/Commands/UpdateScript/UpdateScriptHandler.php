<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\UpdateScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Dto\ScriptAccess;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(UpdateScriptCommand::class)]
final readonly class UpdateScriptHandler extends CommandHandler
{
    /**
     * Updates the script, and has every process load the scripts again.
     *
     * @param  UpdateScriptCommand  $command
     * @param  Script  $script
     * @param  Actor  $actor
     * @param  UpdateScriptData  $data
     * @return Generator<int, mixed, mixed, Script>
     */
    public function handle(
        UpdateScriptCommand $command,
        Script $script,
        Actor $actor,
        UpdateScriptData $data,
    ): Generator {
        $access = new ScriptAccess($command->baseSource);

        // Before the event of the change, which has others read the scripts.
        yield new RaiseCompiledScriptsVersion();

        $script->updateWith($actor, $access, $data);

        return $script;
    }
}
