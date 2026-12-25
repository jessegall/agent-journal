<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Support\ReceivedWork;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReopened;

/**
 * Has the turn of an agent count for every chat it read a message of, so it uses only what all of them allow.
 */
final readonly class AddReadChatToRun
{
    public function __construct(
        private DriverRunStore $runs,
        private CommandBus $commands,
        private ReceivedWork $work,
    ) {}

    /**
     * Adds the chat of the message, and what its writer worked for, to the run the reader works in; a user works in none.
     */
    public function handle(MessageRead|MessageReopened $read): void
    {
        foreach ($this->runs->findFirst(DriverRunFilters::byActors($read->readerId)->open()) as $run) {
            foreach ($this->work->subjectsOf($read->inboxId, [$read->messageId]) as $subject) {
                $this->commands->dispatch(new AddRunSubjectCommand($run->id, $subject));
            }
        }
    }
}
