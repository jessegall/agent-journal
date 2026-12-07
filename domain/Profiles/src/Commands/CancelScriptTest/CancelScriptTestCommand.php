<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CancelScriptTest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 */
#[HandledBy(CancelScriptTestHandler::class)]
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class CancelScriptTestCommand extends ScriptCommand
{
    public function __construct(public string $runId, public StartProfileKey $profile) {}
}
