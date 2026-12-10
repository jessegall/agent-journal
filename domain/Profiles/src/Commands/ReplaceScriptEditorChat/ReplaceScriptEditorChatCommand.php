<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReplaceScriptEditorChat;

use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use App\Support\Data\RecordIdentity;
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
