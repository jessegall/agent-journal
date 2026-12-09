<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Dtos\ShowProfileDraftPayload;
use Domain\Profiles\Support\ProfileDraftValidator;

/**
 * Answers a profile's shared draft with what checking it finds now.
 */
final readonly class ShowProfileDraftController
{
    public function __invoke(ShowProfileDraftPayload $call, ProfileDraftValidator $drafts): ProfileDraftData
    {
        return $drafts->draft($call->profile);
    }
}
