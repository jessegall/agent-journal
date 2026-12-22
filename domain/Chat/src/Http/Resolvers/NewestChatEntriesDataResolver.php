<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Entries\ChatChangeCursor;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Http\Requests\ChatRequest;
use Inertia\Support\Header;
use Override;

/**
 * What changed among the newest entries of the chat the address names since the page last read them, read as
 * something happens in that chat. A visit of the page sends none, as it brings a page of the chat already.
 *
 * @implements PageResolver<Option<ChatEntryChangesData>>
 */
final readonly class NewestChatEntriesDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private ChatRequest $request,
        private ChatEntryPager $pager,
        private ChatEntryReader $reader,
    ) {}

    /**
     * The newest entries made or changed since the cursor the page sent, or all of them when the cursor is unknown, of
     * other facts of the chat, or older than the newest page; none on a visit.
     *
     * @return Option<ChatEntryChangesData>
     */
    #[Override]
    public function resolve(): Option
    {
        if (! $this->request->hasHeader(Header::PARTIAL_ONLY)) {
            return new None();
        }

        $inbox = $this->request->record();
        $page = $this->pager->newest($inbox);
        $cursor = $this->reader->cursorOf($inbox);

        foreach ($this->earlierCursorOf($page, $cursor) as $earlier) {
            $changed = $this->pager->changedIn($inbox, $page, $earlier->checkedAt);

            return new Some($this->reader->changesOf($inbox, $page, $changed, $cursor));
        }

        return new Some($this->reader->changesOf($inbox, $page, $page, $cursor));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return $this->request->place();
    }

    /**
     * The cursor the page sent, when only the entries changed since make the difference to the page now.
     *
     * @param  ChatEntryPage  $page
     * @param  ChatChangeCursor  $cursor
     * @return Option<ChatChangeCursor>
     */
    private function earlierCursorOf(ChatEntryPage $page, ChatChangeCursor $cursor): Option
    {
        return $this->request->changeCursor()
            ->filter($cursor->continues(...))
            ->filter(static fn (ChatChangeCursor $earlier): bool => $page->holdsEverythingSince($earlier->checkedAt));
    }
}
