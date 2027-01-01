<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Actors\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatComposerTopSource;
use Domain\Chat\Data\ChatComposerTopData;
use Domain\JournalLinks\Contracts\GuestNoticeSource;
use Domain\JournalLinks\Data\GuestListData;
use Domain\JournalLinks\Data\GuestRowData;
use Domain\JournalLinks\Events\SharedChatEvent;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Support\GuestHosts;
use Domain\JournalLinks\Support\GuestPlaces;
use Domain\JournalLinks\Support\GuestRowReader;
use Override;

/**
 * The guests of a chat, listed above its message box.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class GuestComposerTop implements ChatComposerTopSource
{
    public function __construct(
        private CurrentActor $viewer,
        private GuestHosts $hosts,
        private GuestRowReader $rows,
        private Journal $journal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function topOf(string $inboxId): Option
    {
        $guests = array_values(array_filter($this->rows->read($inboxId), self::hasJoined(...)));

        if ($guests === []) {
            return new None();
        }

        $canEnd = $this->hosts->mayInvite($this->viewer->actor()->actorId(), $inboxId);
        $component = PageComponentData::ofPage(self::class, 'components/composer/GuestList');

        $seen = array_map(self::idOf(...), $guests);

        return new Some(new ChatComposerTopData($component, new GuestListData($guests, $canEnd, $this->noticesFor($inboxId)), $seen));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusalFor(string $inboxId, array $seen): Option
    {
        $guests = GuestLink::query()->forInbox($inboxId)->notEnded()->whereNotNull('joined_at')
            ->limit(GuestPlaces::IN_CHAT_LIMIT)
            ->textsOf('id');

        if (array_diff($guests, $seen) === []) {
            return new None();
        }

        return new Some(__('journal-links.guest.unseen'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function events(): array
    {
        return [SharedChatEvent::class];
    }

    /**
     * The notices of the other domains about the chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function noticesFor(string $inboxId): array
    {
        $notices = [];

        foreach ($this->journal->extensions()->implementing(GuestNoticeSource::class)->make() as $source) {
            array_push($notices, ...$source->noticesFor($inboxId));
        }

        return $notices;
    }

    /**
     * The id of the link of the row.
     */
    private static function idOf(GuestRowData $row): string
    {
        return $row->id;
    }

    /**
     * Whether somebody took the link of the row.
     */
    private static function hasJoined(GuestRowData $row): bool
    {
        return $row->isJoined;
    }
}
