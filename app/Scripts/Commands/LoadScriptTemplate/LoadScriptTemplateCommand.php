<?php

declare(strict_types=1);

namespace App\Scripts\Commands\LoadScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Scripts\Dtos\ScriptTemplateLoad;
use App\Scripts\Policies\ScriptTemplatePolicy;

/**
 * @extends Command<ProfileDraftData>
 */
#[RetainedActorRequestKey]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Edit)]
final readonly class LoadScriptTemplateCommand extends Command
{
    public function __construct(public ProfileKey $profile, public ScriptTemplateLoad $load) {}
}
