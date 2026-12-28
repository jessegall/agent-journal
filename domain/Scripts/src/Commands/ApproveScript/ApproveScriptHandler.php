<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\ApproveScript;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Dto\ScriptVocabulary;
use Domain\Scripts\Jobs\RaiseCompiledScriptsVersion;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRevision;
use Generator;

#[Handles(ApproveScriptCommand::class)]
final readonly class ApproveScriptHandler extends CommandHandler
{
    public function __construct(private ScriptRegistry $registry) {}

    /**
     * Approves the version the user saw, which only a user does, and has every process load the scripts again.
     *
     * @param  Script  $script
     * @param  ScriptRevision  $revision
     * @param  Actor  $actor
     * @return Generator<int, mixed, mixed, Script>
     */
    public function handle(Script $script, ScriptRevision $revision, Actor $actor): Generator
    {
        // Before the event of the change, which has others read the scripts.
        yield new RaiseCompiledScriptsVersion();

        $script->approve($revision, $actor, ScriptVocabulary::of($this->registry));

        return $script;
    }
}
