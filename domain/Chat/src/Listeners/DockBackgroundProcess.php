<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Events\BackgroundProcessCreated;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Docks a process an agent started in the chat its run works in; nothing for a run of anything else or a chat that is
 * gone.
 */
#[DisplayOnly]
final readonly class DockBackgroundProcess
{
    public function __construct(
        private ChatApi $chat,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Offers the process to the dock of the chat of its run.
     */
    public function handle(BackgroundProcessCreated $created): void
    {
        $record = RecordReference::to(Process::class, $created->processId);

        foreach ($this->runs->originOfProcess($created->processId) as $origin) {
            foreach (InboxSubject::inboxIdOf($origin->subject)->filter($this->inboxes->exists(...)) as $inboxId) {
                $this->chat->dock($inboxId, $record);
            }
        }
    }
}
