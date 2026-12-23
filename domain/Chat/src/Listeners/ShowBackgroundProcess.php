<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Shell\Events\BackgroundProcessCreated;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Shows a process an agent started as a card in the chat its run works in, at the place where it started; nothing for
 * one a native child started, for a run of anything else, or for a chat that is gone.
 */
#[DisplayOnly]
final readonly class ShowBackgroundProcess
{
    public function __construct(
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Writes the place of the process in the chat of its run, and offers its card to the dock there.
     */
    public function handle(BackgroundProcessCreated $created): void
    {
        if ($created->isOfSubagent) {
            return;
        }

        foreach ($this->runs->originOfProcess($created->processId) as $origin) {
            $inboxId = InboxSubject::inboxIdOf($origin->subject);

            foreach ($inboxId->flatMap($this->inboxes->findById(...)) as $inbox) {
                $this->showIn($inbox->id, $origin, $created->processId);
            }
        }
    }

    /**
     * Shows the process in the chat as the agent whose run started it.
     */
    private function showIn(string $inboxId, RunOrigin $origin, string $processId): void
    {
        $dockable = new ImmediateDockable(RecordReference::to(Process::class, $processId));

        $this->current->actingAs(
            $origin->actorId,
            fn (): mixed => $this->commands->dispatch(new ShowRecordCommand($inboxId, $dockable)),
        );
    }
}
