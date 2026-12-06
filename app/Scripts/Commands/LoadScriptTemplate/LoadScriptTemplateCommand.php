<?php

declare(strict_types=1);

namespace App\Scripts\Commands\LoadScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\ProfileKey;
use App\Scripts\Dtos\ScriptTemplateLoad;
use App\Scripts\Policies\ScriptTemplatePolicy;
use App\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<ProfileDraftData>
 */
#[RetainedActorRequestKey]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Edit)]
final readonly class LoadScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public ProfileKey $profile, public ScriptTemplateLoad $load) {}
}
