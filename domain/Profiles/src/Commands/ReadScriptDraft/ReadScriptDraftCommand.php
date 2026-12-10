<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReadScriptDraft;

use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<ProfileDraftData>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class ReadScriptDraftCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile) {}
}
