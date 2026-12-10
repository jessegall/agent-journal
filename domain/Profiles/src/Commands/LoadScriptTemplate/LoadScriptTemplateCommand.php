<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\LoadScriptTemplate;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\ProfileCommand;
use Domain\Scripts\Dtos\ScriptTemplateLoad;

/**
 * @extends ProfileCommand<ProfileDraftData>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class LoadScriptTemplateCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public ScriptTemplateLoad $load) {}
}
