<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Http\Requests\NotificationUnreadUpdateRequest;
use Domain\Notifications\Models\Notification;
use Illuminate\Http\RedirectResponse;

/**
 * The Mark all read action of the notifications list.
 */
final readonly class UpdateUnreadNotificationsController
{
    public function __construct(
        private PageCommandDispatcher $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Marks every unread notification of the signed-in actor read and goes back to the page, saying how many.
     */
    public function __invoke(NotificationUnreadUpdateRequest $request): RedirectResponse
    {
        $mailbox = $this->current->actor()->actorId();
        $notificationIds = Notification::query()->unreadFor($mailbox)->pluck('id')->map(strval(...))->values()->all();

        if ($notificationIds !== []) {
            $this->markAsRead($notificationIds);
        }

        $count = count($notificationIds);

        return $this->responder->backWithNotice(__('notifications.controllers.update_unread.invoke.back_with_notice', [
            'count' => $count,
        ]));
    }

    /**
     * Marks the notifications as read; not found when one is gone meanwhile.
     *
     * @param  list<string>  $notificationIds
     */
    private function markAsRead(array $notificationIds): void
    {
        $data = UpdateNotificationData::fromNotificationStatus(NotificationStatus::Read);

        $this->commands->dispatch(new UpdateNotificationCommand($notificationIds, $data));
    }
}
