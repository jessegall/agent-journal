<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Http\Requests\DeleteNotificationRequest;
use Domain\Notifications\Models\Notification;
use Illuminate\Http\RedirectResponse;

/**
 * Deletes one notification of the viewer's own mailbox and goes to the list.
 */
#[Policy(Notification::class, Authorize::Delete)]
final readonly class DeleteNotificationController
{
    public function __construct(private PageCommandDispatcher $commands, private PageActionResponder $responder) {}

    /**
     * Deletes the notification.
     */
    public function __invoke(DeleteNotificationRequest $request, Notification $target): RedirectResponse
    {
        $this->commands->dispatch(new DeleteNotificationCommand($target->id));

        return $this->responder->afterDelete($target->id, __('notifications.actions.deleted'));
    }
}
