<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Support\ScriptAccessResolver;
use Generator;
use PhpOption\None;

#[Handles(DeleteScriptCommand::class)]
final readonly class DeleteScriptHandler extends CommandHandler
{
    public function __construct(private ScriptAccessResolver $access) {}

    /**
     * Deletes the script, and has every process load the scripts again.
     *
     * @param  Script  $script
     * @param  Actor  $actor
     * @return Generator<int, mixed, mixed, void>
     */
    public function handle(Script $script, Actor $actor): Generator
    {
        $access = $this->access->accessOf($actor, $script->binding(), None::create());

        $script->deleteBy($access);

        yield new RaiseCompiledScriptsVersion();
    }
}
