<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Events\MessageRead;

/**
 * Has the turn of an agent count for every chat it read a message of, so it uses only what all of them allow.
 */
final readonly class AddReadChatToRun
{
    public function __construct(private DriverRunStore $runs, private CommandBus $commands) {}

    /**
     * Adds the chat of the message to the run the reader works in; a user works in none.
     */
    public function handle(MessageRead $read): void
    {
        foreach ($this->runs->openRunOfActor($read->readerId) as $run) {
            $this->commands->dispatch(new AddRunSubjectCommand($run->id, InboxSubject::of($read->inboxId)));
        }
    }
}
