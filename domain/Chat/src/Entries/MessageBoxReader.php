<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Entries\Dto\MessageBox;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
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

    public function __construct(private InboxesApi $inboxes) {}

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

        $subjects = $boxes->map(static fn (ChatMark $box): string => $box->boxedInboxId())->unique()->values()->all();

        $all = ChatMark::query()
            ->inInbox($boxes->firstOrFail()->inbox_id)
            ->messageBoxesOf($subjects)
            ->where('id', '>=', $boxes->min('id'))
            ->newestFirst()
            ->get()
            ->groupBy(static fn (ChatMark $box): string => $box->boxedInboxId());

        $read = [];
        $filters = InboxFilters::all()->withMembers()->only($subjects);

        $members = $this->inboxes->findMany($filters)
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds());

        foreach ($boxes as $box) {
            $next = $all[$box->boxedInboxId()]->last(static fn (ChatMark $other): bool => $other->id > $box->id);
            $memberIds = $members->get($box->boxedInboxId(), []);

            $nextBox = Option::fromValue($next);

            foreach ($this->boxOf($box, $memberIds, $nextBox) as $held) {
                $read[$box->id] = $held;
            }
        }

        return $read;
    }

    /**
     * What the box holds until the next one; none when nothing of it is left.
     *
     * @param  ChatMark  $box
     * @param  list<string>  $memberIds  the actors in the box's inbox
     * @param  Option<ChatMark>  $next
     * @return Option<MessageBox>
     */
    private function boxOf(ChatMark $box, array $memberIds, Option $next = new None()): Option
    {
        $filters = MessageFilters::inInbox($box->boxedInboxId());

        foreach ($next as $later) {
            $filters = $filters->before($later->firstMessagePosition());
        }

        $first = $box->firstMessagePosition()->toText();
        $preview = $filters->last(2)->withQuoteAndFiles();
        $held = $this->inboxes->findMessages($preview)->values();

        $inBox = $held->filter(
            static fn (MessageContract $message): bool => ChatEntryPage::positionOf($message)->toText() >= $first,
        );

        $newest = Option::fromValue($inBox->last());
        $count = $inBox->count();

        // A box with one message is counted by what was read.
        if ($count > 1) {
            $counted = $filters->last(self::COUNT_LIMIT);

            $count = $this->inboxes->findMessages($counted, new MessageHeaders())
                ->filter(static fn ($message): bool => ChatEntryPage::positionOf($message)->toText() >= $first)
                ->count();
        }

        $previous = Option::fromValue($held->first())->filter(static fn (): bool => $held->count() > 1);

        return $newest->map(fn (MessageContract $message): MessageBox => new MessageBox(
            $message,
            $previous,
            $count,
            $memberIds,
            $next->isEmpty(),
        ));
    }
}
