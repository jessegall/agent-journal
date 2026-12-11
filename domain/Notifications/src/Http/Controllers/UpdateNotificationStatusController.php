<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Notifications\Http\Requests\UpdateNotificationStatusRequest;
use Domain\Notifications\NotificationsStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Mark read and Mark unread actions of a notification's reader.
 */
final readonly class UpdateNotificationStatusController
{
    public function __construct(
        private NotificationsStore $notifications,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Marks the notification as the request asks and goes back to the page, saying where it stands.
     */
    public function __invoke(UpdateNotificationStatusRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();
        $updated = $this->notifications->update($actor, $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->statusNotice());
    }
}
