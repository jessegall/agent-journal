<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Events\GuestJoined;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;

/**
 * Notifies the one who invited a guest that somebody joined.
 */
#[RequiresOptionalDomain(NotificationsDomain::class)]
final readonly class NotifyInviterOfGuest
{
    public function __construct(private InboxesApi $inboxes, private NotificationsApi $notifications) {}

    /**
     * Writes the one notification of the visit.
     */
    public function handle(GuestJoined $event): void
    {
        foreach ($event->inboxId as $inboxId) {
            $filters = InboxFilters::forAnyOf([$event->inviterActorId])->only($inboxId);

            foreach ($this->inboxes->findMany($filters) as $inbox) {
                $text = $event->readsEarlier
                    ? __('journal-links.guest.joined.earlier')
                    : __('journal-links.guest.joined.new');

                $this->notifications->create(
                    __('journal-links.guest.joined.title', ['chat' => $inbox->label]),
                    $text,
                    $event->inviterActorId,
                    new Some($event->linkId),
                );
            }
        }
    }
}
