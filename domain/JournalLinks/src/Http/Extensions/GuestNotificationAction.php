<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Extensions;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Policies\GuestLinkPolicy;
use Domain\Notifications\Contracts\NotificationActionSource;
use Domain\Notifications\NotificationsDomain;
use Override;

/**
 * Ends the access of a guest from the notification of their joining.
 */
#[RequiresOptionalDomain(NotificationsDomain::class)]
final readonly class GuestNotificationAction implements NotificationActionSource
{
    public function __construct(private CurrentActor $viewer, private GuestLinkPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionFor(string $occurrence): Option
    {
        $links = GuestLink::query()->notEnded()->whereKey($occurrence)->option()
            ->filter(fn (GuestLink $link): bool => $this->policy->delete($this->viewer->actor(), $link));

        return $links->map(static fn (GuestLink $link): PageActionData => PageActionData::ofCommand(
            __('journal-links.guest.end_access'),
            EndGuestLinkCommand::class,
            $link->id,
        )->asDangerous());
    }
}
