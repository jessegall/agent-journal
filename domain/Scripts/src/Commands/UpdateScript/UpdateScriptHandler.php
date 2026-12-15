<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\UpdateScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Scripting\ScriptBindingRegistry;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Dtos\ScriptAccess;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(UpdateScriptCommand::class)]
final readonly class UpdateScriptHandler extends CommandHandler
{
    public function __construct(private ScriptBindingRegistry $bindings) {}

    /**
     * Updates the script, and has every process load the scripts again.
     *
     * @param  UpdateScriptCommand  $command
     * @param  Script  $script
     * @param  Actor  $actor
     * @param  UpdateScriptData  $data
     * @return Generator<int, mixed, mixed, Script>
     */
    public function handle(UpdateScriptCommand $command, Script $script, Actor $actor, UpdateScriptData $data): Generator
    {
        $savedScripts = Script::query()->newestFirst()->get()->load('newestRevision')->values()->all();

        $script->updateWith($actor, $savedScripts, $this->accessOf($command, $actor, $script), $data);

        yield new RaiseCompiledScriptsVersion();

        return $script;
    }

    /**
     * What the change needs to know about its writer.
     */
    private function accessOf(UpdateScriptCommand $command, Actor $actor, Script $script): ScriptAccess
    {
        $isEditAllowed = $script->binding()->map(fn (RecordReference $record): bool => $this->bindings->canEdit($actor, $record))->getOrElse(true);

        return ScriptAccess::from(['seenSource' => $command->baseSource, 'isEditAllowed' => $isEditAllowed]);
    }
}
