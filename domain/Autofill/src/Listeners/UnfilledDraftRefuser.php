<?php

declare(strict_types=1);

namespace Domain\Autofill\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\UpdateDraft\UpdateDraftCommand;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Models\Draft;
use Domain\Core\Agents\InboxSubject;

/**
 * Refuses the drafts a drafter read and left unfilled when its run ends. One requested while it ran waits for the next run.
 */
#[ReadsWholeTable('drafts are removed once used, so the table holds few', ['drafts'])]
final readonly class UnfilledDraftRefuser
{
    public function __construct(private CommandBus $commands, private DriverRunStore $runs) {}

    /**
     * Refuses each draft of the run's chat that waited before the run started.
     */
    public function handle(DriverRunEnded $event): void
    {
        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $this->refuseDraftsIn($inboxId, $event->runId);
        }
    }

    /**
     * Refuses each draft of the chat that waited before the run started.
     */
    private function refuseDraftsIn(string $inboxId, string $runId): void
    {
        $startedAt = $this->runs->findOrFailById($runId)->createdAt;
        $draftIds = Draft::query()->waitingInChat($inboxId)->createdBefore($startedAt)->textsOf('id');

        $data = UpdateDraftData::fromDialogDraftStatus(DialogDraftStatus::Refused);

        foreach ($draftIds as $draftId) {
            $this->commands->dispatch(new UpdateDraftCommand($draftId, $data));
        }
    }
}
