<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\ApproveScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Models\Script;
use Generator;

#[Handles(ApproveScriptCommand::class)]
final readonly class ApproveScriptHandler extends CommandHandler
{
    /**
     * Approves the newest version, which only a user does, and has every process load the scripts again.
     *
     * @param  Script  $script
     * @param  Actor  $actor
     * @return Generator<int, mixed, mixed, Script>
     */
    public function handle(Script $script, Actor $actor): Generator
    {
        $script->approve($actor);

        yield new RaiseCompiledScriptsVersion();

        return $script;
    }
}
