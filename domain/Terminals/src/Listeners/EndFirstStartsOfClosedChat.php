<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Terminals\Commands\EndFirstStart\EndFirstStartCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Ends the wait for a first start once its chat is archived or deleted.
 */
final readonly class EndFirstStartsOfClosedChat
{
    public function __construct(private CommandBus $commands) {}

    public function handle(InboxArchived|InboxDeleted $event): void
    {
        $key = 'terminals.chat_notice.first_start_archived';

        if ($event instanceof InboxDeleted) {
            $key = 'terminals.chat_notice.first_start_deleted';
        }

        foreach (TerminalChat::query()->inInbox($event->inboxId)->waitingForFirstStart()->pluck('id') as $chatId) {
            $this->commands->dispatch(new EndFirstStartCommand($chatId, new Some(__($key))));
        }
    }
}
