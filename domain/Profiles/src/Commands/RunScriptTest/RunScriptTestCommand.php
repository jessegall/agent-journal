<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RunScriptTest;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\ProfileCommand;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptTestRunReceipt;

/**
 * @extends ProfileCommand<ScriptTestRunReceipt>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class RunScriptTestCommand extends ProfileCommand
{
    public function __construct(
        public StartProfileKey $profile,
        public ScriptScenario $scenario,
        public int $workingVersion,
    ) {}
}
