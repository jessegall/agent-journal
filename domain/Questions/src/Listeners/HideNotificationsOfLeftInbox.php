<?php

declare(strict_types=1);

namespace Domain\Questions\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Contracts\RequestKey;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Events\InboxLeft;
use Domain\Questions\Commands\HideLeftInboxNotifications\HideLeftInboxNotificationsCommand;

/**
 * An actor that left an inbox no longer sees the notifications of questions asked of it there.
 */
final readonly class HideNotificationsOfLeftInbox implements Listener
{
    private const string TRUSTED_ENTRY = 'left inbox';

    public function __construct(private JournalCommandDispatcher $journal, private RequestKey $keys) {}

    public function handle(InboxLeft $event): void
    {
        $command = new HideLeftInboxNotificationsCommand($event->actor, $event->inboxId);
        $piece = "hide-left-inbox-{$event->inboxId}-{$event->actor->type}-{$event->actor->id}";
        $batch = 0;

        do {
            $hidden = $this->keys->forChild("{$piece}-{$batch}", fn () => $this->hide($command));
            $batch++;
        } while ($hidden === HideLeftInboxNotificationsCommand::BATCH);
    }

    private function hide(HideLeftInboxNotificationsCommand $command): int
    {
        return $this->journal->runAsJournal(CommandEntry::EngineCleanup, self::TRUSTED_ENTRY, $command)->get();
    }
}
