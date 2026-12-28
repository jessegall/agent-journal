<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessOrigin;
use App\Engine\Shell\Events\BackgroundProcessCreated;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Support\ChatMarkSender;
use Domain\Core\Agents\InboxSubject;

/**
 * Shows a process an agent started, or work of the journal its edits set off, as a card in the chat it works in, at the
 * place where it started; nothing for one a native child started, for one no chat shows, or for a chat that is gone.
 */
#[DisplayOnly]
final readonly class ShowBackgroundProcess
{
    public function __construct(
        private ProcessReader $processes,
        private CurrentActor $current,
        private ChatMarkSender $marks,
    ) {}

    /**
     * Writes the place of the process in its chat, and offers its card to the dock there.
     */
    public function handle(BackgroundProcessCreated $created): void
    {
        if ($created->isOfNative) {
            return;
        }

        foreach ($this->processes->originOf($created->processId) as $origin) {
            $inboxId = InboxSubject::inboxIdOf($origin->subject);

            foreach ($inboxId as $id) {
                $this->showIn($id, $origin, $created->processId);
            }
        }
    }

    /**
     * Shows the process in the chat as the agent it belongs to.
     */
    private function showIn(string $inboxId, ProcessOrigin $origin, string $processId): void
    {
        $dockable = new ImmediateDockable(RecordReference::to(Process::class, $processId));
        $command = new MarkAndDockRecordCommand($inboxId, $dockable);

        $this->current->actingAs($origin->actorId, fn () => $this->marks->send($command));
    }
}
