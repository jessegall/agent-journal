<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use Domain\Profiles\Data\ProfileRunData;
use Domain\Profiles\Dtos\ShowProfileRunPayload;
use Domain\Profiles\Http\Resolvers\ProfileRunResolver;

/**
 * Answers one of the caller's own profile runs with its recorded steps; another actor's run is not found.
 */
final readonly class ShowProfileRunController
{
    public function __invoke(ShowProfileRunPayload $call): ProfileRunData
    {
        $runId = strtolower($call->id);
        $profileRun = ProfileRunResolver::one($runId)->resolve();

        return ProfileRunData::from($profileRun);
    }
}
