<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\ChronologicalPosition;
use Domain\Chat\Entries\Dtos\ChatEntryPage;
use Domain\Chat\Enums\ChatEntryDirection;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads a chat a page at a time, its messages and marks as one row in the order they happened.
 */
final readonly class ChatEntryPager
{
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
    public function newest(Inbox $inbox): ChatEntryPage
    {
        return $this->olderThan($inbox, None::create(), self::PAGE_SIZE, hasNewer: false);
    }

    /**
     * The page the cursor asks for.
     */
    public function at(Inbox $inbox, ChatEntryCursor $cursor): ChatEntryPage
    {
        $position = new Some($cursor->position);

        return match ($cursor->direction) {
            ChatEntryDirection::Older => $this->olderThan($inbox, $position, self::PAGE_SIZE, hasNewer: true),
            ChatEntryDirection::Newer => $this->newerThan($inbox, $position),
            ChatEntryDirection::Around => $this->around($inbox, $cursor->position),
        };
    }

    /**
     * The page that begins a few entries above the position.
     */
    public function around(Inbox $inbox, ChronologicalPosition $position): ChatEntryPage
    {
        $above = $this->olderThan($inbox, new Some($position), self::ENTRIES_ABOVE, hasNewer: true);
        $last = Option::fromValue($above->records->last())->map(ChronologicalPosition::of(...));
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
     * @param  Inbox  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $size
     * @param  bool  $hasNewer
     * @return ChatEntryPage
     */
    private function olderThan(Inbox $inbox, Option $position, int $size, bool $hasNewer): ChatEntryPage
    {
        $messages = self::messagesBefore($inbox, $position, $size + 1);
        $marks = self::marksBefore($inbox, $position, $size + 1);
        $nearest = self::inOrder($messages, $marks)->reverse()->values();

        return ChatEntryPage::from([
            'records' => $nearest->take($size)->reverse()->values(),
            'previous' => Option::fromValue($nearest->get($size))->map(ChronologicalPosition::of(...)),
            'hasNewer' => $hasNewer,
        ]);
    }

    /**
     * The entries just after the position, or the first ones for none.
     *
     * @param  Inbox  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @return ChatEntryPage
     */
    private function newerThan(Inbox $inbox, Option $position): ChatEntryPage
    {
        $messages = self::messagesAfter($inbox, $position, self::PAGE_SIZE + 1);
        $marks = self::marksAfter($inbox, $position, self::PAGE_SIZE + 1);
        $nearest = self::inOrder($messages, $marks);

        return ChatEntryPage::from([
            'records' => $nearest->take(self::PAGE_SIZE)->values(),
            'previous' => $position,
            'hasNewer' => $nearest->count() > self::PAGE_SIZE,
        ]);
    }

    /**
     * The messages just before the position, or the last ones for none, the last first.
     *
     * @param  Inbox  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, Message>
     */
    private static function messagesBefore(Inbox $inbox, Option $position, int $limit): Collection
    {
        foreach ($position as $before) {
            return $inbox->getMessagesBefore($before, $limit);
        }

        return $inbox->getLastMessages($limit);
    }

    /**
     * The marks just before the position, or the last ones for none, the last first.
     *
     * @param  Inbox  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, ChatMark>
     */
    private static function marksBefore(Inbox $inbox, Option $position, int $limit): Collection
    {
        $marks = ChatMark::query()->inInbox($inbox->id);

        foreach ($position as $before) {
            return $marks->nearestBefore($before, $limit)->get();
        }

        return $marks->lastUpTo($limit)->get();
    }

    /**
     * The messages just after the position, or the first ones for none, the first first.
     *
     * @param  Inbox  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, Message>
     */
    private static function messagesAfter(Inbox $inbox, Option $position, int $limit): Collection
    {
        foreach ($position as $after) {
            return $inbox->getMessagesAfter($after, $limit);
        }

        return $inbox->getFirstMessages($limit);
    }

    /**
     * The marks just after the position, or the first ones for none, the first first.
     *
     * @param  Inbox  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, ChatMark>
     */
    private static function marksAfter(Inbox $inbox, Option $position, int $limit): Collection
    {
        $marks = ChatMark::query()->inInbox($inbox->id);

        foreach ($position as $after) {
            return $marks->nearestAfter($after, $limit)->get();
        }

        return $marks->firstUpTo($limit)->get();
    }

    /**
     * The messages and marks as one row, the first created first.
     *
     * @param  Collection<int, Message>  $messages
     * @param  Collection<int, ChatMark>  $marks
     * @return Collection<int, Message|ChatMark>
     */
    private static function inOrder(Collection $messages, Collection $marks): Collection
    {
        return $messages->toBase()->concat($marks)->sortBy(self::positionOf(...))->values();
    }

    /**
     * The text the entries sort by.
     */
    private static function positionOf(Message|ChatMark $record): string
    {
        return ChronologicalPosition::of($record)->toText();
    }
}
