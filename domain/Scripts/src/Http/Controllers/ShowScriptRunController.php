<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use Domain\Scripts\Data\ScriptRunData;
use Domain\Scripts\Dtos\ShowScriptRunPayload;
use Domain\Scripts\Resolvers\ScriptRunResolver;

/**
 * Answers one of the caller's own script runs with its recorded steps; another actor's run is not found.
 *
 * @deprecated
 */
final readonly class ShowScriptRunController
{
    public function __invoke(ShowScriptRunPayload $call): ScriptRunData
    {
        $runId = strtolower($call->id);
        $scriptRun = ScriptRunResolver::one($runId)->resolve();

        return ScriptRunData::from($scriptRun);
    }
}
