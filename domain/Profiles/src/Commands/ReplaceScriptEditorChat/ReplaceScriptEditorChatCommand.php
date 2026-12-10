<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReplaceScriptEditorChat;

use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class ReplaceScriptEditorChatCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public string $position) {}
}
