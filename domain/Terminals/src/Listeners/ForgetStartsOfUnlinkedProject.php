<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Projects\Events\ProjectLinkFolderUnlinked;
use Domain\Terminals\Commands\EndFirstStart\EndFirstStartCommand;
use Domain\Terminals\Commands\ForgetTerminalStart\ForgetTerminalStartCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Forgets the starts that wait in a project whose folder was unlinked, as agents stop using it.
 */
final readonly class ForgetStartsOfUnlinkedProject
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ProjectLinkFolderUnlinked $event): void
    {
        foreach (TerminalChat::query()->forProject($event->projectId)->wantingStart()->get() as $chat) {
            if ($chat->isWaitingForFirstStart()) {
                $reason = new Some(__('terminals.chat_notice.first_start_unlinked'));

                $this->commands->dispatch(new EndFirstStartCommand($chat->id, $reason));

                continue;
            }

            $this->commands->dispatch(new ForgetTerminalStartCommand($chat->id));
        }
    }
}
