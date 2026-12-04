<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RunScriptTest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileCheckPolicy;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptTestRunReceipt;

/**
 * @extends Command<ScriptTestRunReceipt>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfileCheckPolicy::class, AccessType::Test)]
final readonly class RunScriptTestCommand extends Command
{
    public function __construct(
        public ProfileKey $profile,
        public int $workingVersion,
        public ScriptScenario $scenario,
    ) {}
}
