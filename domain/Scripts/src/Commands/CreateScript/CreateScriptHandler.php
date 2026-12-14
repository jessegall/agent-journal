<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(CreateScriptCommand::class)]
final readonly class CreateScriptHandler extends CommandHandler
{
    /**
     * Creates the script, and has every process load the scripts again.
     *
     * @param  Actor  $actor
     * @param  CreateScriptData  $data
     * @return Generator<int, mixed, mixed, Script>
     */
    public function handle(Actor $actor, CreateScriptData $data): Generator
    {
        $savedScripts = Script::query()->newestFirst()->get()->values()->all();
        $script = Script::create($actor, $savedScripts, $data);

        yield new RaiseCompiledScriptsVersion();

        return $script;
    }
}
