<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkChange;
use Illuminate\Support\Collection;

/**
 * Writes what this journal has to say over a link, in a question and in an answer alike: its name, who takes part, how
 * far it is with the other and what changed here. The words are read when they are sent, so the newest ones go.
 */
final readonly class ExchangeWriter
{
    /**
     * How many changes go at once.
     */
    private const int AT_ONCE = 20;

    public function __construct(
        private InboxesApi $inboxes,
        private JournalName $name,
        private LocalMembers $members,
    ) {}

    /**
     * All of it, the changes the other journal does not have yet from the first one on.
     */
    public function of(JournalLink $link): ExchangeData
    {
        $waiting = $link->linkChanges()->limit(self::AT_ONCE + 1)->get();

        return new ExchangeData(
            new JournalNameData($this->name->value()),
            $this->members->of($link),
            ContractVersion::SPOKEN,
            ContractVersion::KNOWN_KINDS,
            $link->received_number,
            $this->tell($link, $waiting->take(self::AT_ONCE)),
            $waiting->count() > self::AT_ONCE,
        );
    }

    /**
     * That who shared the chat here left. It has a number of its own, so the host takes it as news.
     */
    public function goodbye(JournalLink $link): ExchangeData
    {
        return new ExchangeData(
            new JournalNameData($this->name->value()),
            $this->members->tell([$link->actor_id]),
            ContractVersion::SPOKEN,
            ContractVersion::KNOWN_KINDS,
            $link->received_number,
            [ChangeData::ended($link->last_number + 1)],
            false,
        );
    }

    /**
     * The changes as the other journal gets them.
     *
     * @param  JournalLink  $link
     * @param  Collection<int, LinkChange>  $changes
     * @return list<ChangeData>
     */
    private function tell(JournalLink $link, Collection $changes): array
    {
        if ($changes->isEmpty()) {
            return [];
        }

        $written = $changes->filter(static fn (LinkChange $change): bool => $change->kind->is(LinkChangeKind::Written));
        $filters = MessageFilters::inInbox($link->inbox_id->get())
            ->only($written->pluck('message_id')->unique()->values()->all())
            ->withQuoteAndFiles();

        $messages = $this->inboxes->findMessages($filters);
        $answeredIds = $messages->map(
            static fn (MessageContract $message): string => $message->repliesToMessageId->getOrElse(''),
        );

        $sharedIds = $this->sharedIdsOf($link, $changes->pluck('message_id')->concat($answeredIds));

        return $changes
            ->map(static fn (LinkChange $change): ChangeData => match ($change->kind) {
                LinkChangeKind::Written, LinkChangeKind::Deleted => $messages->has($change->message_id)
                    ? self::written($change, $messages[$change->message_id], $sharedIds)
                    : ChangeData::deleted($change->number, $change->message_id),
                LinkChangeKind::ReactionAdded, LinkChangeKind::ReactionRemoved, LinkChangeKind::Read =>
                    ChangeData::ofMember($change, $sharedIds[$change->message_id] ?? ''),
                LinkChangeKind::Ended => ChangeData::ended($change->number),
            })
            ->values()
            ->all();
    }

    /**
     * What both journals call the messages, by their id here.
     *
     * @param  JournalLink  $link
     * @param  Collection<array-key, string>  $messageIds
     * @return array<string, string>
     */
    private function sharedIdsOf(JournalLink $link, Collection $messageIds): array
    {
        return $link->linkedMessages()
            ->whereIn('message_id', $messageIds->filter()->unique()->values()->all())
            ->pluck('shared_id', 'message_id')
            ->all();
    }

    /**
     * The message with the words it has now.
     *
     * @param  LinkChange  $change
     * @param  MessageContract  $message
     * @param  array<string, string>  $sharedIds
     * @return ChangeData
     */
    private static function written(LinkChange $change, MessageContract $message, array $sharedIds): ChangeData
    {
        return new ChangeData(
            $change->number,
            $change->kind->value,
            $message->id,
            max($change->revision, $message->version),
            $message->actorId,
            OutgoingText::of($message),
            $message->repliesToMessageId
                ->map(static fn (string $answeredId): string => $sharedIds[$answeredId] ?? '')
                ->getOrElse(''),
            $message->requestsAnswer,
        );
    }
}
