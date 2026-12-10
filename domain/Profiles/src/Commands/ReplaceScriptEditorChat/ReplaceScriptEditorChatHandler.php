<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReplaceScriptEditorChat;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use Domain\Profiles\Commands\RemoveScriptEditor\RemoveScriptEditorCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class ReplaceScriptEditorChatHandler extends ProfileCommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, RemoveScriptEditorCommand|StartScriptEditorChatCommand, mixed, RecordIdentity>
     */
    public function handle(ReplaceScriptEditorChatCommand $command): Generator
    {
        $profile = $command->profile;

        yield new RemoveScriptEditorCommand($profile, $command->position);

        return yield from $this->childResult(new StartScriptEditorChatCommand($profile));
    }
}
