<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Actions\PageCommandInput;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Http\Requests\UpdateNotificationRequest;
use Domain\Notifications\Models\Notification;
use Illuminate\Http\RedirectResponse;

/**
 * Changes one notification of the viewer's own mailbox and goes back to the page.
 */
#[Policy(Notification::class, Authorize::Update)]
final readonly class UpdateNotificationController
{
    public function __construct(private PageCommandDispatcher $commands) {}

    /**
     * Changes the notification by the values of the form.
     */
    public function __invoke(
        UpdateNotificationRequest $request,
        PageCommandInput $input,
        Notification $target,
    ): RedirectResponse {
        $data = $input->dataOf(UpdateNotificationData::class);

        return $this->commands->dispatchAndGoBack(new UpdateNotificationCommand([$target->id], $data));
    }
}
