<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\Option;
use Domain\Chat\Entries\Dto\BoxedMessages;
use Domain\Chat\Entries\Dto\MessageBox;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageCounts;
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

    /**
     * How many messages of a box are read whole: the newest and the one before it.
     */
    private const int SHOWN_COUNT = 2;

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

        $held = $this->heldBy($boxes);
        $inboxIds = $held->pluck('inboxId')->unique()->values()->all();
        $inboxes = $this->inboxes->findMany(InboxFilters::all()->withMembers()->only($inboxIds));
        $last = $this->lastMessagesOf($held);
        $counts = $this->countsOf($held, $last);
        $read = [];

        foreach ($held as $id => $boxed) {
            $newest = Option::fromValue($last[$id]->last())->filter($boxed->holds(...));

            foreach ($newest as $message) {
                $previous = $last[$id]->except($message->id)->first();

                $read[$id] = new MessageBox(
                    $message,
                    Option::fromValue($previous),
                    $counts->get($id, 1),
                    $inboxes[$boxed->inboxId]->memberActorIds(),
                    $boxed->end->isEmpty(),
                );
            }
        }

        return $read;
    }

    /**
     * Which messages each box holds, by the id of its mark.
     *
     * @param  Collection<int, ChatMark>  $boxes
     * @return Collection<string, BoxedMessages>
     */
    private function heldBy(Collection $boxes): Collection
    {
        $inboxIds = $boxes->map(static fn (ChatMark $box): string => $box->boxedInboxId())->unique()->values()->all();

        $all = ChatMark::query()
            ->inInbox($boxes->firstOrFail()->inbox_id)
            ->messageBoxesOf($inboxIds)
            ->where('id', '>=', $boxes->min('id'))
            ->newestFirst()
            ->get()
            ->groupBy(static fn (ChatMark $box): string => $box->boxedInboxId());

        return $boxes->mapWithKeys(static function (ChatMark $box) use ($all): array {
            $inboxId = $box->boxedInboxId();
            $next = $all[$inboxId]->last(static fn (ChatMark $other): bool => $other->id > $box->id);
            $end = Option::fromValue($next)->map(static fn (ChatMark $later) => $later->firstMessagePosition());

            return [$box->id => new BoxedMessages($inboxId, $box->firstMessagePosition(), $end)];
        });
    }

    /**
     * The last two messages before the end of each box, the oldest first, by the id of its mark.
     *
     * @param  Collection<string, BoxedMessages>  $held
     * @return Collection<string, Collection<string, MessageContract>>
     */
    private function lastMessagesOf(Collection $held): Collection
    {
        $untilEnds = $held->map(static fn (BoxedMessages $boxed): MessageFilters => $boxed->untilEnd());
        $selections = $untilEnds->values()->all();

        if ($selections === []) {
            return new Collection();
        }

        $filters = MessageFilters::lastOfEach($selections, self::SHOWN_COUNT);
        $messages = $this->inboxes->findMessages($filters->withQuoteAndFiles());

        return $held->map(static fn (BoxedMessages $boxed): Collection => $messages
            ->filter($boxed->isBeforeEnd(...))
            ->take(-self::SHOWN_COUNT));
    }

    /**
     * How many messages each box holds, by the id of its mark; one that holds fewer than two is left out.
     *
     * @param  Collection<string, BoxedMessages>  $held
     * @param  Collection<string, Collection<string, MessageContract>>  $last
     * @return Collection<string, int>
     */
    private function countsOf(Collection $held, Collection $last): Collection
    {
        $selections = $held
            ->filter(static fn (BoxedMessages $boxed, string $id): bool => $last[$id]->every($boxed->holds(...)))
            ->filter(static fn (BoxedMessages $boxed, string $id): bool => $last[$id]->count() > 1)
            ->map(static fn (BoxedMessages $boxed): MessageFilters => $boxed->selection());

        $format = new MessageCounts($selections->all(), self::COUNT_LIMIT);

        return $this->inboxes->findMessages(MessageFilters::all(), $format);
    }
}
