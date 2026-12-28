<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Dto\ScriptBindingPresence;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Language\ScriptBindingRegistry;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(CreateScriptCommand::class)]
final readonly class CreateScriptHandler extends CommandHandler
{
    public function __construct(private ScriptBindingRegistry $bindings) {}

    /**
     * Creates the script, and has every process load the scripts again.
     *
     * @param  CreateScriptCommand  $command
     * @param  Actor  $actor
     * @param  CreateScriptData  $data
     * @return Generator<int, mixed, mixed, Script>
     */
    public function handle(CreateScriptCommand $command, Actor $actor, CreateScriptData $data): Generator
    {
        $binding = $command->binding->map(RecordReference::fromText(...));
        $isRegistered = $binding->map($this->bindings->isRegistered(...))->getOrElse(true);
        $presence = new ScriptBindingPresence($isRegistered);

        // Before the event of the change, which has others read the scripts.
        yield new RaiseCompiledScriptsVersion();

        return Script::create($actor, $presence, $binding, $data);
    }
}
