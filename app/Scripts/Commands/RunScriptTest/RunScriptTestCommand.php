<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RunScriptTest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileKey;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptTestRunReceipt;
use App\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<ScriptTestRunReceipt>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::Test)]
final readonly class RunScriptTestCommand extends ScriptCommand
{
    public function __construct(
        public ProfileKey $profile,
        public int $workingVersion,
        public ScriptScenario $scenario,
    ) {}
}
