<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\JournalLinks\Commands\RecordLinkChange\RecordLinkChangeCommand;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LocalMembers;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Keeps what changed about a message in a shared chat for the other journal, and tells a host at once.
 */
final readonly class RecordLinkChange implements RecoverableJob, ShouldQueue
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public LinkChangeKind $kind,
    ) {}

    /**
     * Keeps the change when the chat is shared and someone of this journal wrote the message.
     */
    public function handle(CommandBus $commands, InboxesApi $inboxes, LocalMembers $members, Dispatcher $jobs): void
    {
        foreach (JournalLink::query()->notEnded()->forInbox($this->inboxId)->option() as $link) {
            $change = $this->kind->is(LinkChangeKind::Deleted)
                ? $this->deletionIn($link)
                : $this->wordsOf($inboxes, $members);

            foreach ($change as $new) {
                $commands->dispatch(new RecordLinkChangeCommand($link->id, $new));

                if ($link->role->is(JournalLinkRole::Guest)) {
                    $jobs->dispatch(new ExchangeWithHost($link->id));
                }
            }
        }
    }

    /**
     * That the message is gone; none for one the other journal never heard of, or wrote itself.
     *
     * @param  JournalLink  $link
     * @return Option<NewLinkChange>
     */
    private function deletionIn(JournalLink $link): Option
    {
        $isOurs = $link->linkedMessages()->forMessage($this->messageId)->where('is_ours', true)->exists();

        return Option::when($isOurs, fn (): NewLinkChange => new NewLinkChange($this->kind, $this->messageId, 1));
    }

    /**
     * The words the message has now; none when it is gone, or when no user or agent of this journal wrote it.
     *
     * @param  InboxesApi  $inboxes
     * @param  LocalMembers  $members
     * @return Option<NewLinkChange>
     */
    private function wordsOf(InboxesApi $inboxes, LocalMembers $members): Option
    {
        return $inboxes->findMessageById($this->messageId)
            ->filter(static fn (MessageContract $message): bool => $members->tell([$message->actorId]) !== [])
            ->flatMap(fn (MessageContract $message): Option => new Some(
                new NewLinkChange($this->kind, $message->id, max(1, $message->version)),
            ));
    }
}
