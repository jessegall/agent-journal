<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RunScriptTest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptTestRunReceipt;

/**
 * @extends ProfileCommand<ScriptTestRunReceipt>
 */
#[RetainedActorRequestKey]
#[HandledBy(RunScriptTestHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::Test)]
final readonly class RunScriptTestCommand extends ProfileCommand
{
    public function __construct(
        public StartProfileKey $profile,
        public ScriptScenario $scenario,
        public int $workingVersion,
    ) {}
}
