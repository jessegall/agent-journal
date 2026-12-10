<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ValidateScriptDraft;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<ProfileDraftData>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class ValidateScriptDraftCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public int $workingVersion) {}
}
