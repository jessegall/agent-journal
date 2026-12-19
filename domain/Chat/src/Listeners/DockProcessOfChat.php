<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Events\ProcessCreated;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\DockableProcess;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Docks a new command in the chat its run works in; nothing for a command of a run of anything else or a chat that is
 * gone.
 */
final readonly class DockProcessOfChat implements DisplayOnly
{
    public function __construct(
        private CommandBus $commands,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Offers the command to the dock of the chat of its run.
     */
    public function handle(ProcessCreated $created): void
    {
        foreach ($this->runs->originOfProcess($created->processId) as $origin) {
            foreach (InboxSubject::inboxIdOf($origin->subject)->filter($this->isChat(...)) as $inboxId) {
                $this->commands->dispatch(new DockRecordCommand($inboxId, new DockableProcess($created->processId)));
            }
        }
    }

    /**
     * Whether a chat of that id exists.
     */
    private function isChat(string $inboxId): bool
    {
        return $this->inboxes->find($inboxId)->isDefined();
    }
}
