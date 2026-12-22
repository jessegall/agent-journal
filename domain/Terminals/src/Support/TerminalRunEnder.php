<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Models\TerminalChat;

/**
 * Ends the run of a chat in a terminal, and notifies the parent of a subagent why it could not go on.
 */
final readonly class TerminalRunEnder
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Ends the run of the token, with a reason when it had to stop; false for a token of no run.
     */
    public function end(string $token, string $failure): bool
    {
        foreach (DriverRun::query()->issuedToken($token)->option() as $run) {
            $this->tellParent($run, $failure);

            $this->endIfOpen($run);

            return true;
        }

        return false;
    }

    /**
     * Writes to the parent of a subagent why it could not go on; nothing for one that ended well, or a chat of a user.
     */
    private function tellParent(DriverRun $run, string $failure): void
    {
        $chats = TerminalChat::query()->forRun($run->id)->option()
            ->filter(static fn (TerminalChat $chat): bool => ! $run->is_ended && $chat->parent_actor_id->isDefined());

        foreach (Option::fromValue($failure)->isEmpty() ? [] : $chats as $chat) {
            $this->current->actingAs($chat->agent_actor_id, fn (): mixed => $this->inboxes->send(
                $chat->inbox_id,
                __('terminals.subagent.stopped', ['reason' => $failure]),
            ));
        }
    }

    /**
     * Ends the run unless it ended already.
     */
    private function endIfOpen(DriverRun $run): void
    {
        if ($run->is_ended) {
            return;
        }

        $this->commands->dispatch(new EndDriverRunCommand($run->id));
    }
}
