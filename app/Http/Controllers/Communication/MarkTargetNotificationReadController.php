<?php

declare(strict_types=1);

namespace App\Http\Controllers\Communication;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Communication\MarkTargetNotificationReadRequest;
use App\Http\Responses\PageActionResponder;
use App\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Marks the actor's receipt of one shown target, such as a report, read and goes back to the page, which reloads
 * its notifications.
 *
 * @deprecated
 */
final readonly class MarkTargetNotificationReadController
{
    #[DispatchesCommand(MarkNotificationsReadCommand::class)]
    public function __invoke(
        MarkTargetNotificationReadRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}
