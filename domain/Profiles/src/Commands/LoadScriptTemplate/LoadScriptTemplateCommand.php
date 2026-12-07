<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\LoadScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Scripts\Dtos\ScriptTemplateLoad;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<ProfileDraftData>
 */
#[HandledBy(LoadScriptTemplateHandler::class)]
#[RetainedActorRequestKey]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Edit)]
final readonly class LoadScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public StartProfileKey $profile, public ScriptTemplateLoad $load) {}
}
