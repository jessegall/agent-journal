<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\ListProjectOfChat\ListProjectOfChatCommand;
use Domain\Projects\Events\ProjectGivenToChat;

/**
 * Puts the repository of a project on the list of the chat a user gave it to.
 */
final readonly class ListProjectOfChat
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Keeps the project of the chat with its repository.
     */
    public function handle(ProjectGivenToChat $event): void
    {
        $this->commands->dispatch(
            new ListProjectOfChatCommand($event->inboxId, $event->projectId, $event->userId, $event->repository),
        );
    }
}
