<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RemoveScriptEditor;

use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<null>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class RemoveScriptEditorCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public string $position) {}
}
