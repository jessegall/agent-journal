<?php

declare(strict_types=1);

namespace Domain\Scripts\Recipients;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;
use Domain\Scripts\Contracts\UserNoticeSender;
use Override;

/**
 * Sends a user the text of a script as a notification.
 */
#[RequiresOptionalDomain(NotificationsDomain::class)]
final readonly class NotificationSender implements UserNoticeSender
{
    public function __construct(private NotificationsApi $notifications) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(string $userId, string $scriptName, string $text): void
    {
        $this->notifications->create($scriptName, $text, $userId);
    }
}
