<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplaceScriptEditorChat;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use Domain\Chat\Commands\RemoveScriptEditorChat\RemoveScriptEditorChatCommand;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

#[AtomicChildren('Replacing the editor closes its previous placement and creates one new chat.')]
final readonly class ReplaceScriptEditorChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, RemoveScriptEditorChatCommand|StartScriptEditorChatCommand, string|null, string>
     */
    public function handle(ReplaceScriptEditorChatCommand $command): Generator
    {
        yield new RemoveScriptEditorChatCommand($command->profile, $command->position);

        return (yield from Child::run(new StartScriptEditorChatCommand($command->profile)))->get();
    }
}
