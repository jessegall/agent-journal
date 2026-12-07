<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReplaceScriptEditorChat;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Support\Data\RecordIdentity;
use Domain\Profiles\Commands\RemoveScriptEditorChat\RemoveScriptEditorChatCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

#[Atomic]
final readonly class ReplaceScriptEditorChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, RemoveScriptEditorChatCommand|StartScriptEditorChatCommand, mixed, RecordIdentity>
     */
    public function handle(ReplaceScriptEditorChatCommand $command): Generator
    {
        $profile = $command->profile;

        yield new RemoveScriptEditorChatCommand($profile, $command->position);

        return yield from Child::result(new StartScriptEditorChatCommand($profile));
    }
}
