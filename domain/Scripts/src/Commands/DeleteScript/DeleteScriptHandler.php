<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Scripting\ScriptBindingRegistry;
use Domain\Scripts\Dtos\ScriptEditRight;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(DeleteScriptCommand::class)]
final readonly class DeleteScriptHandler extends CommandHandler
{
    public function __construct(private ScriptBindingRegistry $bindings) {}

    /**
     * Deletes the script, and has every process load the scripts again.
     *
     * @param  Script  $script
     * @return Generator<int, mixed, mixed, void>
     */
    public function handle(Script $script, Actor $actor): Generator
    {
        $script->refuseWithout($this->editRightOf($actor, $script));

        $script->delete();

        yield new RaiseCompiledScriptsVersion();
    }

    /**
     * Whether the actor may change the script.
     */
    private function editRightOf(Actor $actor, Script $script): ScriptEditRight
    {
        $isAllowed = $script->binding()->map(fn (RecordReference $record): bool => $this->bindings->canEdit($actor, $record))->getOrElse(true);

        return new ScriptEditRight($isAllowed);
    }
}
