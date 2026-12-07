<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Profiles\Resolvers\ProfileRunResolver;
use App\Profiles\Data\ProfileRunData;
use App\Profiles\Dtos\ShowProfileRunPayload;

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
