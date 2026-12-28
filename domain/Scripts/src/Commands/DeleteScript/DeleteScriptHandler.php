<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(DeleteScriptCommand::class)]
final readonly class DeleteScriptHandler extends CommandHandler
{
    /**
     * Deletes the script, and has every process load the scripts again.
     *
     * @param  Script  $script
     * @return Generator<int, mixed, mixed, void>
     */
    public function handle(Script $script): Generator
    {
        // Before the event of the change, which has others read the scripts.
        yield new RaiseCompiledScriptsVersion();

        $script->delete();
    }
}
