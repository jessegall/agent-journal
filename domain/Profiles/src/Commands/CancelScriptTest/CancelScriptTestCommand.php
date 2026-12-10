<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CancelScriptTest;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<null>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class CancelScriptTestCommand extends ProfileCommand
{
    public function __construct(public string $runId, public StartProfileKey $profile) {}
}
