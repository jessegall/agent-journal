<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use Domain\Profiles\Http\Resolvers\ProfileRunResolver;
use Domain\Profiles\Data\ProfileRunData;
use Domain\Profiles\Dtos\ShowProfileRunPayload;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Answers one of the caller's own profile runs with its recorded steps; another actor's run is not found.
 */
final readonly class ShowProfileRunController
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileRunResolver $run,

    ) {}

    public function __invoke(ShowProfileRunPayload $call): ProfileRunData
    {
        $runId = strtolower($call->id);
        $profileRun = $this->run->withIdAndResults($runId)->one()->resolve();

        return ProfileRunData::from($profileRun);
    }
}
