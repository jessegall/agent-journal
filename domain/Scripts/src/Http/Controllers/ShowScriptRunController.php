<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use Domain\Scripts\Data\ScriptRunData;
use Domain\Scripts\Dtos\ShowScriptRunPayload;
use Domain\Scripts\Resolvers\ScriptRunResolver;

/**
 * Answers one of the caller's own profile runs with its recorded steps; another actor's run is not found.
 */
final readonly class ShowScriptRunController
{
    public function __invoke(ShowScriptRunPayload $call): ScriptRunData
    {
        $runId = strtolower($call->id);
        $profileRun = ScriptRunResolver::one($runId)->resolve();

        return ScriptRunData::from($profileRun);
    }
}
