<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RunScriptTest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use App\Profiles\Commands\Concerns\TargetsScriptProfile;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileCheckPolicy;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Resources\ScriptTestRunResource;

/** @extends Command<ScriptTestRunResource> */
#[Authorize(ProfileCheckPolicy::class, AccessType::Test)]
#[RetainedActorRequestKey]
final readonly class RunScriptTestCommand extends Command implements RecordCommand
{
    use TargetsScriptProfile;

    public function __construct(
        public ProfileKey $profile,
        public int $workingVersion,
        public ScriptScenario $scenario,
    ) {}
}
