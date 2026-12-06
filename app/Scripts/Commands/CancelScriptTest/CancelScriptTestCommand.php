<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileKey;
use App\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class CancelScriptTestCommand extends ScriptCommand
{
    public function __construct(public ProfileKey $profile, public string $runId) {}
}
