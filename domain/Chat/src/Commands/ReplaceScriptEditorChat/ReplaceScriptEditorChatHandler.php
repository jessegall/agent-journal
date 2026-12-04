<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplaceScriptEditorChat;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use Domain\Chat\Commands\RemoveScriptEditorChat\RemoveScriptEditorChatCommand;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Generator;

#[AtomicChildren('Replacing the editor closes its previous placement and creates one new chat.')]
final readonly class ReplaceScriptEditorChatHandler implements CommandHandler
{
    /** @return Generator<int, RemoveScriptEditorChatCommand|StartScriptEditorChatCommand, string|null, string> */
    public function handle(ReplaceScriptEditorChatCommand $command): Generator
    {
        yield new RemoveScriptEditorChatCommand($command->profile, $command->placement);

        return yield new StartScriptEditorChatCommand($command->profile);
    }
}
