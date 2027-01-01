<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Contracts\NotificationActionSource;
use Domain\Notifications\Http\NotificationAction;
use Domain\Notifications\Models\Notification;
use Illuminate\Container\Container;

/**
 * A notification's actions in its list item's menu and on its reader, built from the model.
 */
final class NotificationActionsData extends RecordActionsData
{
    /**
     * Marking the notification read or unread, then deleting it.
     */
    public static function fromNotification(Notification $notification): self
    {
        $action = NotificationAction::offeredFor($notification->status);
        $values = ['status' => $action->status()];

        $mark = PageActionData::ofCommand(
            $action->label(),
            UpdateNotificationCommand::class,
            $notification->id,
            $values,
        );

        $actions = self::of([])->withPrimaryAction($mark);

        foreach (self::fromSources($notification) as $offer) {
            $actions = $actions->withAction($offer);
        }

        return $actions->withDelete(
            DeleteNotificationCommand::class,
            $notification->id,
            __('notifications.actions.delete_question', ['name' => $notification->title]),
            __('notifications.actions.deleted'),
        );
    }

    /**
     * What other domains offer to do about the occurrence of the notification.
     *
     * @param  Notification  $notification
     * @return list<PageActionData>
     */
    private static function fromSources(Notification $notification): array
    {
        $sources = Container::getInstance()->make(Journal::class)->extensions()
            ->implementing(NotificationActionSource::class)->make();

        $offers = [];

        foreach ($notification->occurrence as $occurrence) {
            foreach ($sources as $source) {
                $offers = [...$offers, ...$source->actionFor($occurrence)];
            }
        }

        return $offers;
    }
}
