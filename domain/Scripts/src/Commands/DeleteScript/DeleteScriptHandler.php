<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Scripting\ScriptBindingRegistry;
use Domain\Scripts\Dtos\ScriptAccess;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Generator;
use PhpOption\None;

#[Handles(DeleteScriptCommand::class)]
final readonly class DeleteScriptHandler extends CommandHandler
{
    public function __construct(private ScriptBindingRegistry $bindings) {}

    /**
     * Deletes the script, and has every process load the scripts again.
     *
     * @param  Script  $script
     * @param  Actor  $actor
     * @return Generator<int, mixed, mixed, void>
     */
    public function handle(Script $script, Actor $actor): Generator
    {
        $script->deleteBy($this->accessOf($actor, $script));

        yield new RaiseCompiledScriptsVersion();
    }

    /**
     * What the delete needs to know about its writer.
     */
    private function accessOf(Actor $actor, Script $script): ScriptAccess
    {
        $isEditAllowed = $script->binding()->map(fn (RecordReference $record): bool => $this->bindings->canEdit($actor, $record))->getOrElse(true);

        return ScriptAccess::from(['seenSource' => None::create(), 'isEditAllowed' => $isEditAllowed]);
    }
}
