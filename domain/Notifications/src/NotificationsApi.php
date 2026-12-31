<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * The writes of the notifications for other domains.
 */
#[Scoped]
final readonly class NotificationsApi implements Contracts\NotificationsApi
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(string $title, string $text, string $recipientId, Option $occurrence = new None()): void
    {
        $data = CreateNotificationData::new($title, $text, $recipientId, $occurrence);

        $this->commands->dispatch(new CreateNotificationCommand($data));
    }
}
