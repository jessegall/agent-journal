<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Entries\Dto\MessageBox;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;

/**
 * Reads what the boxes of messages between agents hold: the messages from the first of a box until the first of the next
 * box of the same agents in the chat.
 */
final readonly class MessageBoxReader
{
    /**
     * The most messages counted in one box.
     */
    private const int COUNT_LIMIT = 99;

    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * The boxes among the marks by the id of their mark; one whose messages are all deleted is left out.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, MessageBox>
     */
    public function boxesOf(Collection $marks): array
    {
        $boxes = $marks->filter(static fn (ChatMark $mark): bool => $mark->isMessageBox());

        if ($boxes->isEmpty()) {
            return [];
        }

        $all = ChatMark::query()
            ->inInbox($boxes->firstOrFail()->inbox_id)
            ->messageBoxesOf($boxes->pluck('subject')->unique()->values()->all())
            ->orderBy('id')
            ->get()
            ->groupBy('subject');

        $read = [];
        $members = [];

        foreach ($boxes as $box) {
            $next = $all[$box->subject]->first(static fn (ChatMark $other): bool => $other->id > $box->id);
            $members[$box->subject] ??= $this->inboxes->memberActorIds($box->subject);

            foreach ($this->boxOf($box, Option::fromValue($next), $members[$box->subject]) as $held) {
                $read[$box->id] = $held;
            }
        }

        return $read;
    }

    /**
     * What the box holds until the next one; none when nothing of it is left.
     *
     * @param  ChatMark  $box
     * @param  Option<ChatMark>  $next
     * @param  list<string>  $memberIds  the actors in the box's inbox
     * @return Option<MessageBox>
     */
    private function boxOf(ChatMark $box, Option $next, array $memberIds): Option
    {
        $filters = MessageFilters::inInbox($box->subject);

        foreach ($next as $later) {
            $filters = $filters->before($later->firstMessagePosition());
        }

        $first = $box->firstMessagePosition()->toText();
        // Read as nobody, as seeing the box is not reading the message.
        $held = $this->current->withoutActor(
            fn (): Collection => $this->inboxes->findMessages($filters->last(2)->withQuoteAndFiles())->values(),
        );
        $newest = Option::fromValue($held->last())
            ->filter(
                static fn (MessageContract $message): bool => ChatEntryPage::positionOf($message)->toText() >= $first,
            );

        $count = $newest->isEmpty() ? 0 : $this->inboxes
            ->messageHeaders($filters->last(self::COUNT_LIMIT))
            ->filter(static fn ($message): bool => ChatEntryPage::positionOf($message)->toText() >= $first)
            ->count();

        return $newest->map(fn (MessageContract $message): MessageBox => new MessageBox(
            $message,
            Option::fromValue($held->count() > 1 ? $held->first() : null),
            $count,
            $memberIds,
            $next->isEmpty(),
        ));
    }
}
