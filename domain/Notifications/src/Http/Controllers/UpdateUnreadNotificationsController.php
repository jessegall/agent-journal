<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Notifications\NotificationsStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Mark all read action of the notifications list.
 */
final readonly class UpdateUnreadNotificationsController
{
    public function __construct(
        private NotificationsStore $notifications,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Marks every unread notification of the signed-in actor read and goes back to the page, saying how many.
     */
    public function __invoke(): RedirectResponse
    {
        $count = $this->notifications->readAllFor($this->current->actor());

        return $this->responder->backWithNotice("{$count} notifications marked read.");
    }
}
