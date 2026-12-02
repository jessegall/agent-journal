<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\CheckProfileScriptPayload;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\ProfileDraft;

/**
 * Checks unsaved script text against the language as it stands, saving nothing.
 */
final readonly class CheckProfileScriptController
{
    public function __invoke(CheckProfileScriptPayload $call, ProfileDraftReader $drafts): ProfileDraftData
    {
        $revision = ProfileDraft::createForProfile(ProfileKey::fromString($call->profile))->revision;

        return $drafts->checked($call->profile, $revision, $call->scriptSource());
    }
}
