<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\Ids;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonInterface;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Enums\ChatEntryDirection;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Support\Collection;

/**
 * Reads a chat a page at a time, its messages and marks as one row in the order they happened; a mark is read without
 * the sealed content its dialog opens.
 */
final class ChatEntryPager
{
    /**
     * How many entries a page holds.
     */
    public const int PAGE_SIZE = 25;

    /**
     * How many entries stand above the one a page is around.
     */
    private const int ENTRIES_ABOVE = 10;

    /**
     * The newest page of each chat that was read, by the id of the chat: a page shows it and listens for its records too.
     *
     * @var array<string, ChatEntryPage>
     */
    private array $newest = [];

    public function __construct(private readonly InboxesApi $inboxes, private readonly CurrentActor $current) {}

    /**
     * The newest entries of the chat, read once by each pager.
     */
    public function newest(InboxContract $inbox): ChatEntryPage
    {
        return $this->newest[$inbox->id] ??= $this->olderThan(
            $inbox,
            self::PAGE_SIZE,
            position: None::create(),
            hasNewer: false,
        );
    }

    /**
     * The messages and marks of the page that were made or changed at the time or after it, or whose line is drawn from
     * other records.
     */
    public function changedIn(InboxContract $inbox, ChatEntryPage $page, CarbonInterface $time): ChatEntryPage
    {
        $filters = MessageFilters::inInbox($inbox->id)->only($page->messageIds())->changedSince($time);
        $messageIds = $this->inboxes->findMessages($filters, new Ids());
        $pageMarkIds = array_map(strval(...), $page->marks()->pluck('id')->values()->all());
        $markIds = ChatMark::query()->whereKey($pageMarkIds)->changedSince($time)->textsOf('id');

        return $page->keeping([...$messageIds, ...$markIds]);
    }

    /**
     * The page the cursor names.
     */
    public function at(InboxContract $inbox, ChatEntryCursor $cursor): ChatEntryPage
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
    public function around(InboxContract $inbox, ChronologicalPosition $position): ChatEntryPage
    {
        $above = $this->olderThan($inbox, self::ENTRIES_ABOVE, position: new Some($position), hasNewer: true);
        $last = Option::fromValue($above->records->last())->map(ChatEntryPage::positionOf(...));
        $below = $this->newerThan($inbox, $last);

        $records = $above->records->concat($below->records)->values();

        return new ChatEntryPage($records, $above->previous, $below->hasNewer);
    }

    /**
     * The entries just before the position, or the last ones for none.
     *
     * @param  InboxContract  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $size
     * @param  bool  $hasNewer
     * @return ChatEntryPage
     */
    private function olderThan(
        InboxContract $inbox,
        int $size,
        bool $hasNewer,
        Option $position = new None(),
    ): ChatEntryPage {
        $filters = MessageFilters::inInbox($inbox->id);
        $older = $position->map($filters->before(...))->getOrElse($filters);
        $messages = $this->inboxes->findMessages($older->last($size + 1), new MessageHeaders());
        $marks = $this->marksBefore($inbox, $size + 1, $position);
        $nearest = self::inOrder($messages, $marks)->reverse()->values();

        $records = $nearest->take($size)->reverse()->values();
        $previous = Option::fromValue($nearest->get($size))->map(ChatEntryPage::positionOf(...));

        return new ChatEntryPage($records, $previous, $hasNewer);
    }

    /**
     * The entries just after the position, or the first ones for none.
     *
     * @param  InboxContract  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @return ChatEntryPage
     */
    private function newerThan(InboxContract $inbox, Option $position = new None()): ChatEntryPage
    {
        $filters = MessageFilters::inInbox($inbox->id);
        $newer = $position->map($filters->after(...))->getOrElse($filters);
        $messages = $this->inboxes->findMessages($newer->first(self::PAGE_SIZE + 1), new MessageHeaders());
        $marks = $this->marksAfter($inbox, self::PAGE_SIZE + 1, $position);
        $nearest = self::inOrder($messages, $marks);

        $records = $nearest->take(self::PAGE_SIZE)->values();

        return new ChatEntryPage($records, $position, $nearest->count() > self::PAGE_SIZE);
    }

    /**
     * The marks just before the position, or the last ones for none, the last first.
     *
     * @param  InboxContract  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, ChatMark>
     */
    private function marksBefore(InboxContract $inbox, int $limit, Option $position = new None()): Collection
    {
        $marks = ChatMark::query()->summaries()->standingInChat()->readableBy($this->current->actor(), $inbox);

        foreach ($position as $before) {
            return $marks->nearestBefore($before, $limit)->get();
        }

        return $marks->lastUpTo($limit)->get();
    }

    /**
     * The marks just after the position, or the first ones for none, the first first.
     *
     * @param  InboxContract  $inbox
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, ChatMark>
     */
    private function marksAfter(InboxContract $inbox, int $limit, Option $position = new None()): Collection
    {
        $marks = ChatMark::query()->summaries()->standingInChat()->readableBy($this->current->actor(), $inbox);

        foreach ($position as $after) {
            return $marks->nearestAfter($after, $limit)->get();
        }

        return $marks->firstUpTo($limit)->get();
    }

    /**
     * The messages and marks as one row, the first created first.
     *
     * @param  Collection<string, covariant MessageHeader>  $messages
     * @param  Collection<int, ChatMark>  $marks
     * @return Collection<int, MessageHeader|ChatMark>
     */
    private static function inOrder(Collection $messages, Collection $marks): Collection
    {
        return $messages->values()->concat($marks)->sortBy(self::positionOf(...))->values();
    }

    /**
     * The text the entries sort by.
     */
    private static function positionOf(MessageHeader|ChatMark $record): string
    {
        return ChatEntryPage::positionOf($record)->toText();
    }
}
