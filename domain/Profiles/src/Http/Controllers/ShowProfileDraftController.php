<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use Domain\Profiles\Processes\Readers\ProfileDraftReader;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Dtos\ShowProfileDraftPayload;

/**
 * Answers a profile's shared draft with what checking it finds now.
 */
final readonly class ShowProfileDraftController
{
    public function __invoke(ShowProfileDraftPayload $call, ProfileDraftReader $drafts): ProfileDraftData
    {
        return $drafts->draft($call->profile);
    }
}
