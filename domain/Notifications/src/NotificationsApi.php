<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Contracts\Notifications;
use Domain\Notifications\Data\CreateNotificationData;
use Override;

/**
 * The writes of the notifications for other domains.
 */
final readonly class NotificationsApi implements Notifications
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(string $title, string $text, string $recipientId): void
    {
        $data = CreateNotificationData::new($title, $text, $recipientId);

        $this->commands->dispatch(new CreateNotificationCommand($data));
    }
}
