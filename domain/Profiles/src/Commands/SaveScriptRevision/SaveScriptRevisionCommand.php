<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveScriptRevision;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<int>
 */
#[HandledBy(SaveScriptRevisionHandler::class)]
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::Create)]
final readonly class SaveScriptRevisionCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public int $workingVersion, public int $savedRevision) {}
}
