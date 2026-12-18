<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Enums\ChatEntryDirection;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Support\Collection;

/**
 * Reads a chat a page at a time, its messages and marks as one row in the order they happened; a mark is read without
 * the sealed content its dialog opens.
 */
final readonly class ChatEntryPager
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * How many entries a page holds.
     */
    public const int PAGE_SIZE = 50;

    /**
     * How many entries stand above the one a page is around.
     */
    private const int ENTRIES_ABOVE = 10;

    /**
     * The newest entries of the chat.
     */
    public function newest(InboxResource $inbox): ChatEntryPage
    {
        return $this->olderThan($inbox, self::PAGE_SIZE, position: None::create(), hasNewer: false);
    }

    /**
     * The page the cursor names.
     */
    public function at(InboxResource $inbox, ChatEntryCursor $cursor): ChatEntryPage
    {
        $position = new Some($cursor->position);

        return match ($cursor->direction) {
            ChatEntryDirection::Older => $this->olderThan($inbox, self::PAGE_SIZE, position: $position, hasNewer: true),
            ChatEntryDirection::Newer => $this->newerThan($inbox, $position),
            ChatEntryDirection::Around => $this->around($inbox, $cursor->position),
        };
    }

    /**
     * The page that begins a few entries above the position.
     */
    public function around(InboxResource $inbox, ChronologicalPosition $position): ChatEntryPage
    {
        $above = $this->olderThan($inbox, self::ENTRIES_ABOVE, position: new Some($position), hasNewer: true);
        $last = Option::fromValue($above->records->last())->map(self::chronologicalPositionOf(...));
        $below = $this->newerThan($inbox, $last);

        return ChatEntryPage::from([
            'records' => $above->records->concat($below->records)->values(),
            'previous' => $above->previous,
            'hasNewer' => $below->hasNewer,
        ]);
    }

    /**
     * The entries just before the position, or the last ones for none.
     *
     * @param  InboxResource  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $size
     * @param  bool  $hasNewer
     * @return ChatEntryPage
     */
    private function olderThan(
        InboxResource $inbox,
        int $size,
        bool $hasNewer,
        Option $position = new None(),
    ): ChatEntryPage {
        $messages = $this->inboxes->messagesBefore($inbox->id, $size + 1, $position);
        $marks = self::marksBefore($inbox, $size + 1, $position);
        $nearest = self::inOrder($messages, $marks)->reverse()->values();

        return ChatEntryPage::from([
            'records' => $nearest->take($size)->reverse()->values(),
            'previous' => Option::fromValue($nearest->get($size))->map(self::chronologicalPositionOf(...)),
            'hasNewer' => $hasNewer,
        ]);
    }

    /**
     * The entries just after the position, or the first ones for none.
     *
     * @param  InboxResource  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @return ChatEntryPage
     */
    private function newerThan(InboxResource $inbox, Option $position = new None()): ChatEntryPage
    {
        $messages = $this->inboxes->messagesAfter($inbox->id, self::PAGE_SIZE + 1, $position);
        $marks = self::marksAfter($inbox, self::PAGE_SIZE + 1, $position);
        $nearest = self::inOrder($messages, $marks);

        return ChatEntryPage::from([
            'records' => $nearest->take(self::PAGE_SIZE)->values(),
            'previous' => $position,
            'hasNewer' => $nearest->count() > self::PAGE_SIZE,
        ]);
    }

    /**
     * The marks just before the position, or the last ones for none, the last first.
     *
     * @param  InboxResource  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, ChatMark>
     */
    private static function marksBefore(InboxResource $inbox, int $limit, Option $position = new None()): Collection
    {
        $marks = ChatMark::query()->summaries()->inInbox($inbox->id);

        foreach ($position as $before) {
            return $marks->nearestBefore($before, $limit)->get();
        }

        return $marks->lastUpTo($limit)->get();
    }

    /**
     * The marks just after the position, or the first ones for none, the first first.
     *
     * @param  InboxResource  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, ChatMark>
     */
    private static function marksAfter(InboxResource $inbox, int $limit, Option $position = new None()): Collection
    {
        $marks = ChatMark::query()->summaries()->inInbox($inbox->id);

        foreach ($position as $after) {
            return $marks->nearestAfter($after, $limit)->get();
        }

        return $marks->firstUpTo($limit)->get();
    }

    /**
     * The messages and marks as one row, the first created first.
     *
     * @param  Collection<int, MessageResource>  $messages
     * @param  Collection<int, ChatMark>  $marks
     * @return Collection<int, MessageResource|ChatMark>
     */
    private static function inOrder(Collection $messages, Collection $marks): Collection
    {
        return $messages->toBase()->concat($marks)->sortBy(self::positionOf(...))->values();
    }

    /**
     * The text the entries sort by.
     */
    private static function positionOf(MessageResource|ChatMark $record): string
    {
        return self::chronologicalPositionOf($record)->toText();
    }

    /**
     * The place in time of a message or a mark.
     */
    private static function chronologicalPositionOf(MessageResource|ChatMark $record): ChronologicalPosition
    {
        if ($record instanceof ChatMark) {
            return ChronologicalPosition::of($record);
        }

        return ChronologicalPosition::at($record->createdAt, $record->id);
    }
}
