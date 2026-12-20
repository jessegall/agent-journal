<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\UpdateNotification;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Models\Notification;
use Illuminate\Support\Collection;

#[Handles(UpdateNotificationCommand::class)]
final readonly class UpdateNotificationHandler extends CommandHandler
{
    /**
     * Updates each chosen notification once with the given changes; nothing changes when one of them moved to another
     * mailbox meanwhile.
     *
     * @param  list<Notification>  $notifications
     * @param  UpdateNotificationData  $data
     * @param  Actor  $actor
     * @return list<Notification>
     */
    public function handle(array $notifications, UpdateNotificationData $data, Actor $actor): array
    {
        $chosen = new Collection($notifications)->keyBy('id')->values()->all();

        foreach ($chosen as $notification) {
            $notification->updateWith($actor, $data);
        }

        return $chosen;
    }
}
