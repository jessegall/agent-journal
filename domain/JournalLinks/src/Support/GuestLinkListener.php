<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxGiven;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\JournalLinks\Jobs\CheckGuestLinks;
use Illuminate\Container\Attributes\Singleton;
use Override;

/**
 * Has the guest links of a chat looked at again when who takes part in it, or the chat itself, changed.
 */
#[Singleton]
final readonly class GuestLinkListener implements EventJobSource
{
    public function __construct(private GuestChatCache $guests) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        $isOfAccess = $event instanceof InboxMemberRemoved || $event instanceof InboxMemberUpdated
            || $event instanceof InboxArchived || $event instanceof InboxGiven;

        if (! $isOfAccess || ! $this->guests->hasGuestLink($event->inboxId)) {
            return new None();
        }

        return new Some(new CheckGuestLinks($event->inboxId));
    }
}
