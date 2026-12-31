<?php

declare(strict_types=1);

namespace Domain\Code\Commands\ChooseCodeChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Code\Models\CodeChatChoice;
use Domain\Code\Support\SharedChatReader;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Keeps the chat the person chose.
 */
#[Handles(ChooseCodeChatCommand::class)]
final readonly class ChooseCodeChatHandler extends CommandHandler
{
    public function __construct(private SharedChatReader $shared) {}

    /**
     * Keeps the chat as the one of the project's editor for the actor.
     */
    public function handle(ChooseCodeChatCommand $command, InboxContract $inbox, Actor $actor): void
    {
        $this->shared->refuseShared($command->inboxId);

        CodeChatChoice::ofPerson($command->projectId, $actor)->choose($inbox);
    }
}
